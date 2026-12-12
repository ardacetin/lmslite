<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        return view('studio.pages.index', [
            'pages' => Page::query()->orderByRaw("case when menu = 'none' then 1 else 0 end")->orderBy('position')->orderBy('title')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $page = new Page(['position' => (int) Page::max('position') + 1]);
        $template = $request->query('template');
        if (isset($this->templates()[$template])) {
            $page->fill($this->templates()[$template]);
        }

        return view('studio.pages.form', ['page' => $page, 'templates' => $this->templates()]);
    }

    public function store(Request $request)
    {
        $page = Page::create($this->validated($request));

        return redirect()->route('studio.pages.edit', $page)->with('success', __('Page created.'));
    }

    public function edit(Page $page)
    {
        return view('studio.pages.form', ['page' => $page, 'templates' => []]);
    }

    public function update(Request $request, Page $page)
    {
        $page->update($this->validated($request, $page));

        return redirect()->route('studio.pages.edit', $page)->with('success', __('Page saved.'));
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()->route('studio.pages.index')->with('success', __('Page deleted.'));
    }

    /** Move a page one step up or down in the menu order. */
    public function move(Request $request, Page $page)
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $pages = Page::query()->orderBy('position')->orderBy('title')->get()->values();
        $index = $pages->search(fn ($p) => $p->is($page));
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swap >= 0 && $swap < $pages->count()) {
            $ordered = $pages->all();
            [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];
            foreach ($ordered as $position => $p) {
                if ($p->position !== $position + 1) {
                    $p->update(['position' => $position + 1]);
                }
            }
        }

        return back();
    }

    protected function validated(Request $request, ?Page $page = null): array
    {
        $request->merge(['slug' => Str::slug((string) $request->input('slug')) ?: null]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:80', Rule::unique('pages', 'slug')->ignore($page), Rule::notIn(Page::reservedSlugs())],
            'body' => ['nullable', 'string', 'max:100000'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'menu' => ['required', Rule::in(Page::MENUS)],
            'menu_label' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'slug.not_in' => __('This address is already used by another part of the site. Choose a different one.'),
        ]);

        $data['published'] = $request->boolean('published');
        $data['position'] = (int) ($data['position'] ?? 0);
        if (blank($data['slug'])) {
            unset($data['slug']); // Generated from the title (new pages) or kept as it is.
        }

        return $data;
    }

    /** Starter pages, so a new site gets "About us" and "Contact" in a couple of clicks. */
    protected function templates(): array
    {
        $site = setting('site_name');
        $email = setting('contact_email');

        return [
            'about' => [
                'title' => __('About us'),
                'menu' => 'both',
                'body' => __("## Who we are\n\n:site is an online learning platform. Write here who runs it, why it exists and who it is for.\n\n## What we offer\n\n- Courses you can follow at your own pace\n- Certificates for completed courses\n- Instructors who answer your questions\n\n## Our goal\n\nDescribe what you want learners to achieve.", ['site' => $site]),
            ],
            'contact' => [
                'title' => __('Contact'),
                'menu' => 'both',
                'body' => __("## Get in touch\n\nWe are happy to answer your questions about courses, certificates and your account.\n\n- **Email:** :email\n- **Phone:** [phone number]\n- **Address:** [address]\n\nWe usually reply within two working days.", ['email' => $email ?: __('[contact email address]')]),
            ],
        ];
    }
}
