<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;

/**
 * Serves admin-written pages at /{slug}. Registered as the fallback route, so a page can never
 * shadow another part of the site: every other route is tried first.
 */
class PageController extends Controller
{
    public function show(Request $request, string $slug)
    {
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug), 404);

        $page = Page::query()->where('slug', $slug)->first();

        // Drafts are only visible to admins, so they can check a page before publishing it.
        abort_unless($page && ($page->published || $request->user()?->can('manage-settings')), 404);

        return view('learn.pages.show', ['page' => $page]);
    }
}
