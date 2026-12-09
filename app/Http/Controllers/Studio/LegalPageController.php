<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Support\LegalPages;
use Illuminate\Http\Request;

class LegalPageController extends Controller
{
    public function index()
    {
        return view('studio.legal.index', [
            'pages' => collect(LegalPages::PAGES)->map(fn ($meta, $page) => [
                'title' => LegalPages::title($page),
                'description' => __($meta['description']),
                'icon' => $meta['icon'],
                'published' => LegalPages::published($page),
                'updatedAt' => LegalPages::updatedAt($page),
            ]),
        ]);
    }

    public function edit(Request $request, string $page)
    {
        $fromTemplate = $request->boolean('template');

        return view('studio.legal.edit', [
            'page' => $page,
            'title' => LegalPages::title($page),
            'content' => $fromTemplate ? LegalPages::template($page) : LegalPages::content($page),
            'fromTemplate' => $fromTemplate,
            'published' => LegalPages::published($page),
            'updatedAt' => LegalPages::updatedAt($page),
        ]);
    }

    public function update(Request $request, string $page)
    {
        $data = $request->validate(['content' => ['nullable', 'string', 'max:100000']]);

        LegalPages::save($page, $data['content'] ?? null);

        return redirect()->route('studio.legal.edit', $page)->with('success', LegalPages::published($page)
            ? __(':page saved.', ['page' => LegalPages::title($page)])
            : __(':page is empty, so it is hidden from the site.', ['page' => LegalPages::title($page)]));
    }
}
