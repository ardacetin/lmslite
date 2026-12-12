<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageRevision;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public const STATUSES = ['all', 'published', 'draft', 'scheduled', 'trash'];

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : 'all';
        $search = trim((string) $request->query('q'));

        $query = $status === 'trash' ? Page::onlyTrashed() : Page::query();
        $query->with(['author:id,name', 'editor:id,name', 'parent:id,title'])
            ->when($status === 'published', fn ($q) => $q->live())
            ->when($status === 'draft', fn ($q) => $q->where('published', false))
            ->when($status === 'scheduled', fn ($q) => $q->where('published', true)->where('published_at', '>', now()))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('path', 'like', "%{$search}%")));

        $pages = $query->orderBy('position')->orderBy('title')->get();
        // The full list reads like a tree: children right under their parent, indented.
        $rows = $status === 'all' && $search === '' ? $this->tree($pages) : $pages->map(fn ($p) => ['page' => $p, 'depth' => 0]);

        return view('studio.pages.index', [
            'rows' => $rows,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'all' => Page::count(),
                'published' => Page::live()->count(),
                'draft' => Page::where('published', false)->count(),
                'scheduled' => Page::where('published', true)->where('published_at', '>', now())->count(),
                'trash' => Page::onlyTrashed()->count(),
            ],
            'frontPageId' => (int) setting('front_page_id'),
        ]);
    }

    public function create(Request $request)
    {
        $page = new Page(['position' => (int) Page::withTrashed()->max('position') + 1, 'published' => true]);
        $template = $request->query('template');
        if (isset($this->templates()[$template])) {
            $page->fill($this->templates()[$template]);
        }
        if ($parent = Page::find($request->integer('parent'))) {
            $page->parent_id = $parent->id;
        }

        return view('studio.pages.form', $this->formData($page));
    }

    public function store(Request $request)
    {
        $page = new Page;
        $page->author_id = $request->user()->id;
        $this->save($request, $page);

        return redirect()->route('studio.pages.edit', $page)->with('success', $page->published ? __('Page published.') : __('Draft saved.'));
    }

    public function edit(Page $page)
    {
        return view('studio.pages.form', $this->formData($page));
    }

    public function update(Request $request, Page $page)
    {
        $wasLive = $page->isLive();
        $this->save($request, $page);

        $message = match (true) {
            ! $page->published => __('Draft saved.'),
            $page->isScheduled() => __('Page scheduled for :date.', ['date' => $page->published_at->translatedFormat('d F Y H:i')]),
            $wasLive => __('Page updated.'),
            default => __('Page published.'),
        };

        return redirect()->route('studio.pages.edit', $page)->with('success', $message);
    }

    public function duplicate(Request $request, Page $page)
    {
        $copy = $page->replicate(['slug', 'path', 'author_id', 'editor_id', 'featured_image']);
        $copy->title = __(':title (copy)', ['title' => $page->title]);
        $copy->slug = null;
        $copy->published = false;
        $copy->published_at = null;
        $copy->menu = 'none';
        $copy->password = null;
        $copy->visibility = $page->visibility === 'password' ? 'public' : $page->visibility;
        $copy->author_id = $copy->editor_id = $request->user()->id;
        if ($page->featured_image && Storage::disk('public')->exists($page->featured_image)) {
            $copy->featured_image = 'pages/'.Str::random(40).'.'.pathinfo($page->featured_image, PATHINFO_EXTENSION);
            Storage::disk('public')->copy($page->featured_image, $copy->featured_image);
        }
        $copy->save();
        $copy->saveRevision($request->user());

        return redirect()->route('studio.pages.edit', $copy)->with('success', __('Page copied as a draft.'));
    }

    /** Move to the trash; it can be restored from there. */
    public function destroy(Page $page)
    {
        $this->trash($page);

        return redirect()->route('studio.pages.index')->with('success', __('Page moved to the trash.'));
    }

    public function restore(string $page)
    {
        $page = Page::onlyTrashed()->where('slug', $page)->firstOrFail();
        $this->restoreAsDraft($page);

        return redirect()->route('studio.pages.index', ['status' => 'trash'])->with('success', __('“:title” restored as a draft.', ['title' => $page->title]));
    }

    public function forceDelete(string $page)
    {
        $page = Page::onlyTrashed()->where('slug', $page)->firstOrFail();
        $this->purge($page);

        return redirect()->route('studio.pages.index', ['status' => 'trash'])->with('success', __('Page deleted permanently.'));
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:publish,draft,trash,restore,delete'],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ], ['ids.required' => __('Select at least one page.')]);

        $pages = Page::withTrashed()->whereIn('id', $data['ids'])->get();
        foreach ($pages as $page) {
            match ($data['action']) {
                'publish' => $page->trashed() ?: $page->forceFill(['published' => true, 'editor_id' => $request->user()->id])->save(),
                'draft' => $page->trashed() ?: $page->forceFill(['published' => false, 'editor_id' => $request->user()->id])->save(),
                'trash' => $page->trashed() ?: $this->trash($page),
                'restore' => $page->trashed() ? $this->restoreAsDraft($page) : null,
                'delete' => $page->trashed() ? $this->purge($page) : null,
            };
        }

        return back()->with('success', trans_choice(':count page updated.|:count pages updated.', $pages->count(), ['count' => $pages->count()]));
    }

    /** Move a page one step up or down among the pages next to it (same parent). */
    public function move(Request $request, Page $page)
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $siblings = Page::query()->where('parent_id', $page->parent_id)->orderBy('position')->orderBy('title')->get()->values();
        $index = $siblings->search(fn ($p) => $p->is($page));
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swap >= 0 && $swap < $siblings->count()) {
            $ordered = $siblings->all();
            [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];
            foreach ($ordered as $position => $p) {
                if ($p->position !== $position + 1) {
                    $p->forceFill(['position' => $position + 1])->saveQuietly();
                }
            }
        }

        return back();
    }

    public function setFrontPage(Page $page)
    {
        if (! $page->isLive() || $page->visibility !== 'public') {
            return back()->with('error', __('Only a published page that everyone can see can be the homepage.'));
        }
        app(Settings::class)->set(['front_page_id' => $page->id]);

        return back()->with('success', __('“:title” is now the homepage.', ['title' => $page->title]));
    }

    public function resetFrontPage()
    {
        app(Settings::class)->set(['front_page_id' => null]);

        return back()->with('success', __('The homepage shows the default layout again.'));
    }

    public function revisions(Page $page)
    {
        return view('studio.pages.revisions', ['page' => $page, 'revisions' => $page->revisions()->with('user:id,name')->get()]);
    }

    public function restoreRevision(Request $request, Page $page, PageRevision $revision)
    {
        abort_unless($revision->page_id === $page->id, 404);

        $page->forceFill(['title' => $revision->title, 'body' => $revision->body, 'editor_id' => $request->user()->id])->save();
        $page->saveRevision($request->user());

        return redirect()->route('studio.pages.edit', $page)->with('success', __('Revision from :date restored.', ['date' => $revision->created_at->translatedFormat('d F Y H:i')]));
    }

    /* ------------------------------------------------------------------ */

    protected function save(Request $request, Page $page): void
    {
        $data = $this->validated($request, $page);
        $publishAt = $data['published_at'] ?? null;
        $password = $data['password'] ?? null;
        unset($data['published_at'], $data['password']);

        $page->fill($data);
        $page->published = $request->input('intent') !== 'draft';
        // A date in the future schedules the page; without a date it goes live now (or keeps its original date).
        if (filled($publishAt)) {
            $page->published_at = $publishAt;
        } elseif ($page->published) {
            $page->published_at = $page->published_at && $page->published_at->isPast() ? $page->published_at : now();
        } else {
            $page->published_at = null;
        }
        $page->noindex = $request->boolean('noindex');
        if ($page->visibility === 'password' && filled($password)) {
            $page->password = $password;
        }
        $page->editor_id = $request->user()->id;

        $disk = Storage::disk('public');
        if (($request->boolean('remove_featured_image') || $request->hasFile('featured_image')) && $page->featured_image) {
            $disk->delete($page->featured_image);
            $page->featured_image = null;
        }
        if ($request->hasFile('featured_image')) {
            $page->featured_image = $request->file('featured_image')->store('pages', 'public');
        }

        $page->save();
        $page->saveRevision($request->user());

        $settings = app(Settings::class);
        if ($request->boolean('front_page') && $page->isLive() && $page->visibility === 'public') {
            $settings->set(['front_page_id' => $page->id]);
        } elseif ($page->isFrontPage() && (! $request->boolean('front_page') || ! $page->isLive() || $page->visibility !== 'public')) {
            $settings->set(['front_page_id' => null]);
        }
    }

    protected function validated(Request $request, Page $page): array
    {
        $request->merge(['slug' => Str::slug((string) $request->input('slug')) ?: null]);
        $blocked = $page->exists ? $page->descendantIds() : [];

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:80', Rule::unique('pages', 'slug')->ignore($page),
                Rule::when(! $request->filled('parent_id'), [Rule::notIn(Page::reservedSlugs())])],
            'body' => ['nullable', 'string', 'max:500000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('pages', 'id')->whereNull('deleted_at'), Rule::notIn($blocked)],
            'template' => ['required', Rule::in(Page::TEMPLATES)],
            'visibility' => ['required', Rule::in(Page::VISIBILITIES)],
            'password' => [Rule::requiredIf(fn () => $request->input('visibility') === 'password' && ! $page->getRawOriginal('password')), 'nullable', 'string', 'min:4', 'max:100'],
            'published_at' => ['nullable', 'date'],
            'menu' => ['required', Rule::in(Page::MENUS)],
            'menu_label' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ], [
            'slug.not_in' => __('This address is already used by another part of the site. Choose a different one.'),
            'parent_id.not_in' => __('A page cannot be placed under itself or one of its own subpages.'),
        ]);

        $data['position'] = (int) ($data['position'] ?? 0);
        unset($data['featured_image'], $data['password']);
        if (blank($data['slug'])) {
            unset($data['slug']); // Generated from the title (new pages) or kept as it is.
        }

        return $data + ['password' => $request->input('password')];
    }

    protected function formData(Page $page): array
    {
        $blocked = $page->exists ? $page->descendantIds() : [];

        return [
            'page' => $page,
            'parents' => $this->tree(Page::query()->whereNotIn('id', $blocked)->orderBy('position')->orderBy('title')->get(['id', 'parent_id', 'title', 'position'])),
            'templates' => $page->exists ? [] : $this->templates(),
            'revisionCount' => $page->exists ? $page->revisions()->count() : 0,
        ];
    }

    /** Pages ordered as a tree (parents first, then their children), each with its depth. */
    protected function tree(Collection $pages): Collection
    {
        $byParent = $pages->groupBy(fn ($p) => (int) $p->parent_id);
        $ids = $pages->pluck('id')->all();
        $rows = collect();
        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, $rows) {
            foreach ($byParent->get($parentId, []) as $page) {
                $rows->push(['page' => $page, 'depth' => $depth]);
                if ($depth < 10) {
                    $walk($page->id, $depth + 1);
                }
            }
        };
        $walk(0, 0);
        // Pages whose parent is not in this list (e.g. it is in the trash) still appear, at the top level.
        foreach ($pages as $page) {
            if ($page->parent_id && ! in_array($page->parent_id, $ids, true)) {
                $rows->push(['page' => $page, 'depth' => 0]);
                $walk($page->id, 1);
            }
        }

        return $rows->unique(fn ($r) => $r['page']->id)->values();
    }

    protected function trash(Page $page): bool
    {
        if ($page->isFrontPage()) {
            app(Settings::class)->set(['front_page_id' => null]);
        }

        return (bool) $page->delete();
    }

    protected function restoreAsDraft(Page $page): void
    {
        $page->restore();
        $page->forceFill(['published' => false])->save();
    }

    protected function purge(Page $page): void
    {
        // Subpages move up to the deleted page's parent, like in WordPress.
        Page::withTrashed()->where('parent_id', $page->id)->get()->each(fn (Page $child) => $child->forceFill(['parent_id' => $page->parent_id])->save());
        if ($page->featured_image) {
            Storage::disk('public')->delete($page->featured_image);
        }
        $page->forceDelete();
    }

    /** Starter pages, so a new site gets "About us" and "Contact" in a couple of clicks. */
    protected function templates(): array
    {
        $site = e(setting('site_name'));
        $email = e(setting('contact_email') ?: __('[contact email address]'));

        return [
            'about' => [
                'title' => __('About us'),
                'menu' => 'both',
                'body' => __('<h2>Who we are</h2><p>:site is an online learning platform. Write here who runs it, why it exists and who it is for.</p><h2>What we offer</h2><ul><li><p>Courses you can follow at your own pace</p></li><li><p>Certificates for completed courses</p></li><li><p>Instructors who answer your questions</p></li></ul><h2>Our goal</h2><p>Describe what you want learners to achieve.</p>', ['site' => $site]),
            ],
            'contact' => [
                'title' => __('Contact'),
                'menu' => 'both',
                'body' => __('<h2>Get in touch</h2><p>We are happy to answer your questions about courses, certificates and your account.</p><ul><li><p><strong>Email:</strong> :email</p></li><li><p><strong>Phone:</strong> [phone number]</p></li><li><p><strong>Address:</strong> [address]</p></li></ul><p>We usually reply within two working days.</p>', ['email' => $email]),
            ],
        ];
    }
}
