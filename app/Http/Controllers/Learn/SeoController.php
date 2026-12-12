<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Support\Brand;
use App\Support\LegalPages;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Files that crawlers and AI agents look for at the site root: sitemap.xml, robots.txt,
 * llms.txt and a fallback favicon. Only public, published content is listed.
 */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0'],
            ['loc' => route('courses.index'), 'priority' => '0.9'],
        ]);

        if (setting('show_programs')) {
            $urls->push(['loc' => route('programs.index'), 'priority' => '0.7']);
        }
        if (setting('show_batches')) {
            $urls->push(['loc' => route('batches.index'), 'priority' => '0.7']);
        }
        if (setting('show_blog')) {
            $urls->push(['loc' => route('blog.index'), 'priority' => '0.7']);
        }

        foreach (Course::published()->latest('updated_at')->get(['id', 'slug', 'updated_at']) as $course) {
            $urls->push(['loc' => route('courses.show', $course), 'lastmod' => $course->updated_at, 'priority' => '0.8']);
        }
        if (setting('show_programs')) {
            foreach (Program::published()->get() as $program) {
                $urls->push(['loc' => route('programs.show', $program), 'lastmod' => $program->updated_at, 'priority' => '0.6']);
            }
        }
        if (setting('show_batches')) {
            foreach (Batch::published()->get() as $batch) {
                $urls->push(['loc' => route('batches.show', $batch), 'lastmod' => $batch->updated_at, 'priority' => '0.6']);
            }
        }
        if (setting('show_blog')) {
            foreach (Post::published()->where('noindex', false)->latest('published_at')->get() as $post) {
                $urls->push(['loc' => route('blog.show', $post), 'lastmod' => $post->updated_at, 'priority' => '0.6']);
            }
        }
        $frontPageId = (int) setting('front_page_id');
        foreach (Page::live()->where('visibility', 'public')->where('noindex', false)->whereKeyNot($frontPageId)->orderBy('position')->get(['id', 'path', 'updated_at']) as $page) {
            $urls->push(['loc' => url($page->path), 'lastmod' => $page->updated_at, 'priority' => '0.5']);
        }
        foreach (LegalPages::links() as $page => $link) {
            $urls->push(['loc' => $link['url'], 'lastmod' => LegalPages::updatedAt($page), 'priority' => '0.3']);
        }

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /studio',
            'Disallow: /settings',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** A plain Markdown overview of the site for language models (llmstxt.org). */
    public function llms(): Response
    {
        $line = fn (string $title, string $url, ?string $about = null) => '- ['.$title.']('.$url.')'
            .($about ? ': '.Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($about))), 160) : '');

        $out = ['# '.setting('site_name'), ''];
        if ($tagline = trim((string) __((string) setting('site_tagline')))) {
            $out[] = '> '.$tagline;
            $out[] = '';
        }

        $courses = Course::published()->orderBy('title')->get(['id', 'slug', 'title', 'short_introduction']);
        if ($courses->isNotEmpty()) {
            $out[] = '## '.__('Courses');
            $out[] = '';
            foreach ($courses as $course) {
                $out[] = $line($course->title, route('courses.show', $course), $course->short_introduction);
            }
            $out[] = '';
        }

        if (setting('show_programs') && ($programs = Program::published()->orderBy('title')->get())->isNotEmpty()) {
            $out[] = '## '.__('Programs');
            $out[] = '';
            foreach ($programs as $program) {
                $out[] = $line($program->title, route('programs.show', $program), $program->description);
            }
            $out[] = '';
        }

        if (setting('show_blog') && ($posts = Post::published()->latest('published_at')->take(20)->get())->isNotEmpty()) {
            $out[] = '## '.__('Blog');
            $out[] = '';
            foreach ($posts as $post) {
                $out[] = $line($post->title, route('blog.show', $post), $post->excerptText(160));
            }
            $out[] = '';
        }

        if ($legal = LegalPages::links()) {
            $out[] = '## '.__('Optional');
            $out[] = '';
            foreach ($legal as $link) {
                $out[] = $line($link['title'], $link['url']);
            }
            $out[] = '';
        }

        return response(implode("\n", $out))->header('Content-Type', 'text/markdown; charset=UTF-8');
    }

    /** Used when no favicon or logo has been uploaded: a graduation cap in the brand colour. */
    public function favicon(): Response
    {
        $color = Brand::primary();
        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="{$color}"/><path fill="#fff" d="M32 15 6 27l26 12 20-9.2V42h4V27L32 15Zm-14 22.6V45c0 3.9 6.3 7 14 7s14-3.1 14-7v-7.4l-14 6.4-14-6.4Z"/></svg>
            SVG;

        return response($svg)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
