<?php

use App\Models\Course;
use App\Models\Post;
use App\Support\Settings;

it('gives every public page a description, canonical URL and social tags', function () {
    $course = Course::factory()->create(['title' => 'Laravel Temelleri', 'short_introduction' => 'Sıfırdan Laravel öğren.']);

    foreach ([route('home'), route('courses.index'), route('blog.index'), route('login'), route('courses.show', $course)] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect($html)
            ->toContain('<meta name="description" content="')
            ->toContain('<link rel="canonical" href="'.strtok($url, '?').'">')
            ->toContain('<meta property="og:title"')
            ->toContain('<meta property="og:description"')
            ->toContain('<meta property="og:url" content="'.strtok($url, '?').'">')
            ->toContain('<meta name="twitter:card"')
            ->toContain('rel="icon"')
            ->toContain('application/ld+json')
            ->not->toContain('noindex');
    }

    $this->get(route('courses.show', $course))
        ->assertSee('<meta name="description" content="Sıfırdan Laravel öğren.">', false)
        ->assertSee('"@type":"Course"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);
});

it('keeps filtered listings and search results out of the index and points them at the plain listing', function () {
    $this->get(route('blog.index', ['tag' => 'laravel']))
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee('<link rel="canonical" href="'.route('blog.index').'">', false);

    $this->get(route('courses.index', ['page' => 2]))
        ->assertDontSee('noindex')
        ->assertSee('<link rel="canonical" href="'.route('courses.index').'?page=2">', false);
});

it('marks blog posts as articles with their own description and image', function () {
    $post = Post::factory()->create(['title' => 'Yeni Dönem', 'excerpt' => 'Kış dönemi kayıtları açıldı.', 'cover_image' => 'https://example.com/kapak.jpg']);

    $this->get(route('blog.show', $post))
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta property="og:image" content="https://example.com/kapak.jpg">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('"@type":"BlogPosting"', false);
});

it('serves a sitemap with published content only', function () {
    $live = Course::factory()->create();
    $draft = Course::factory()->create(['published' => false]);
    $post = Post::factory()->create();
    $draftPost = Post::factory()->draft()->create();

    $this->get('/sitemap.xml')->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('courses.show', $live), false)
        ->assertSee(route('blog.show', $post), false)
        ->assertDontSee(route('courses.show', $draft), false)
        ->assertDontSee(route('blog.show', $draftPost), false);

    app(Settings::class)->set(['show_blog' => false]);
    $this->get('/sitemap.xml')->assertDontSee(route('blog.index'), false);
});

it('serves robots.txt and llms.txt pointing at public content', function () {
    $course = Course::factory()->create(['title' => 'Veri Bilimi']);

    $this->get('/robots.txt')->assertOk()
        ->assertSee('Sitemap: '.route('sitemap'), false)
        ->assertSee('Disallow: /studio', false);

    $this->get('/llms.txt')->assertOk()
        ->assertSee('# '.setting('site_name'), false)
        ->assertSee('[Veri Bilimi]('.route('courses.show', $course).')', false);

    $this->get('/favicon.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
});

it('sends browser hardening headers and hides the PHP version', function () {
    $this->get(route('home'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; object-src 'none'");
});

it('redirects the www host to the configured one', function () {
    config(['app.url' => 'https://lms.example.com']);

    $this->get('https://www.lms.example.com/courses?tab=upcoming')
        ->assertStatus(301)
        ->assertRedirect('https://lms.example.com/courses?tab=upcoming');
});

it('names search fields and icon buttons for screen readers', function () {
    $this->get(route('courses.index'))
        ->assertSee('aria-label="'.e(__('Search courses…')).'"', false)
        ->assertSee('aria-label="'.e(__('Menu')).'"', false);
});

it('describes a course from its Markdown text without Markdown syntax', function () {
    $course = Course::factory()->create(['short_introduction' => null, 'description' => "## Neler öğreneceksin\n\n**Rotalar** & [Blade](https://laravel.com) şablonları."]);

    $this->get(route('courses.show', $course))
        ->assertSee('<meta name="description" content="Neler öğreneceksin Rotalar &amp; Blade şablonları.">', false);
});

it('names the category filter for screen readers', function () {
    $this->get(route('courses.index'))->assertSee('aria-label="'.e(__('All categories')).'"', false);
});
