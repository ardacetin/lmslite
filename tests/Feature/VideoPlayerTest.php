<?php

use App\Models\Course;
use App\Support\Markdown;

it('recognises the video sources the player supports', function (string $url, ?array $expected) {
    expect(Markdown::videoSource($url))->toBe($expected);
})->with([
    ['https://www.youtube.com/watch?v=ImtZ5yENzgE', ['provider' => 'youtube', 'id' => 'ImtZ5yENzgE']],
    ['https://www.youtube.com/watch?list=PL1&v=ImtZ5yENzgE', ['provider' => 'youtube', 'id' => 'ImtZ5yENzgE']],
    ['https://youtu.be/ImtZ5yENzgE', ['provider' => 'youtube', 'id' => 'ImtZ5yENzgE']],
    ['https://www.youtube.com/shorts/ImtZ5yENzgE', ['provider' => 'youtube', 'id' => 'ImtZ5yENzgE']],
    ['https://vimeo.com/76979871', ['provider' => 'vimeo', 'id' => '76979871']],
    ['https://cdn.example.com/intro.mp4', ['provider' => 'html5', 'src' => 'https://cdn.example.com/intro.mp4']],
    ['https://example.com/page', null],
]);

it('plays lesson and course videos in our own player instead of the YouTube embed', function () {
    $course = Course::factory()->withLessons()->create(['video_link' => 'https://youtu.be/ImtZ5yENzgE']);
    $lesson = $course->lessons()->first();
    $lesson->update(['video_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE', 'include_in_preview' => true]);

    $this->get(route('courses.show', $course))->assertOk()
        ->assertSee('data-video-player', false)
        ->assertSee('data-plyr-provider="youtube"', false)
        ->assertSee('data-plyr-embed-id="ImtZ5yENzgE"', false);

    $this->get(route('lessons.show', [$course, $lesson]))->assertOk()
        ->assertSee('data-plyr-embed-id="ImtZ5yENzgE"', false)
        ->assertDontSee('<iframe src="https://www.youtube-nocookie.com/embed/ImtZ5yENzgE" class="size-full" allowfullscreen allow', false);
});
