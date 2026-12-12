<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Serves admin-written pages at /{path} (e.g. /about or /about/team). Registered as the fallback route,
 * so a page can never shadow another part of the site: every other route is tried first.
 */
class PageController extends Controller
{
    public const PATH = '/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\/[a-z0-9]+(?:-[a-z0-9]+)*){0,9}$/';

    public function show(Request $request, string $path)
    {
        $path = trim($path, '/');
        abort_unless(preg_match(self::PATH, $path), 404);

        $page = Page::query()->where('path', $path)->first();
        abort_unless($page, 404);

        if ($page->isFrontPage()) {
            return redirect()->route('home', status: 301);
        }

        return $this->render($request, $page);
    }

    public function render(Request $request, Page $page)
    {
        $user = $request->user();
        if (! $page->visibleTo($user)) {
            // Members-only pages ask visitors to log in; everything else that is hidden does not exist.
            abort_unless($page->isLive() && $page->visibility === 'members', 404);

            return redirect()->guest(route('login'));
        }

        if (! $page->unlocked() && ! $user?->can('manage-settings')) {
            return response()->view('learn.pages.password', ['page' => $page], 200);
        }

        $page->loadMissing('parent');

        return view('learn.pages.show', [
            'page' => $page,
            'ancestors' => $page->ancestors(),
            'nav' => $page->template === 'sidebar' ? $this->sectionNav($page) : null,
        ]);
    }

    public function unlock(Request $request, Page $page)
    {
        abort_unless($page->isLive() && $page->needsPassword(), 404);

        $request->validate(['password' => ['required', 'string', 'max:100']]);

        if (! Hash::check($request->input('password'), $page->password)) {
            return back()->withErrors(['password' => __('That password is not correct.')]);
        }

        $request->session()->put("page_access.{$page->id}", $page->accessToken());

        return redirect()->to($page->url());
    }

    /** The branch this page belongs to: its top-level page and the live pages under it. */
    protected function sectionNav(Page $page): array
    {
        $root = $page->root();
        $pages = Page::query()->live()->where('visibility', '!=', 'password')->orderBy('position')->orderBy('title')
            ->get(['id', 'parent_id', 'title', 'menu_label', 'path', 'visibility']);
        $byParent = $pages->groupBy(fn ($p) => (int) $p->parent_id);
        $items = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$items, $byParent) {
            foreach ($byParent->get($parentId, []) as $child) {
                $items[] = ['page' => $child, 'depth' => $depth];
                if ($depth < 5) {
                    $walk($child->id, $depth + 1);
                }
            }
        };
        $walk($root->id, 1);

        return ['root' => $root, 'items' => $items];
    }
}
