<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Support\LegalPages;
use App\Support\Markdown;

class LegalPageController extends Controller
{
    public function show(string $page)
    {
        abort_unless(LegalPages::published($page), 404);

        return view('learn.legal.show', [
            'page' => $page,
            'title' => LegalPages::title($page),
            'html' => Markdown::html(LegalPages::rendered($page)),
            'updatedAt' => LegalPages::updatedAt($page),
            'others' => array_diff_key(LegalPages::links(), [$page => true]),
        ]);
    }
}
