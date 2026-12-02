<?php

use App\Support\Markdown;

it('converts youtube and vimeo links to embed urls', function (string $url, ?string $expected) {
    expect(Markdown::embedUrl($url))->toBe($expected);
})->with([
    ['https://www.youtube.com/watch?v=ImtZ5yENzgE', 'https://www.youtube-nocookie.com/embed/ImtZ5yENzgE'],
    ['https://youtu.be/ImtZ5yENzgE', 'https://www.youtube-nocookie.com/embed/ImtZ5yENzgE'],
    ['https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'],
    ['https://example.com/video', null],
    ['', null],
]);

it('strips raw html and unsafe links from markdown', function () {
    $html = Markdown::render("# Başlık\n\n<script>alert(1)</script>\n\n[x](javascript:alert(1))");

    expect($html)->toContain('<h1>Başlık</h1>')
        ->not->toContain('<script>')
        ->not->toContain('javascript:');
});

it('detects direct video files', function () {
    expect(Markdown::isVideoFile('https://cdn.example.com/a.mp4'))->toBeTrue()
        ->and(Markdown::isVideoFile('https://youtube.com/watch?v=1'))->toBeFalse();
});
