<?php

use App\Models\Post;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lists only live posts publicly', function () {
    $live = Post::factory()->create(['title' => 'Canlı Yazı']);
    Post::factory()->draft()->create(['title' => 'Taslak Yazı']);
    Post::factory()->scheduled()->create(['title' => 'Gelecek Yazı']);

    $this->get(route('blog.index'))->assertOk()
        ->assertSee('Canlı Yazı')
        ->assertDontSee('Taslak Yazı')
        ->assertDontSee('Gelecek Yazı');

    $this->get(route('blog.show', $live))->assertOk()->assertSee('Canlı Yazı');
    expect($live->fresh()->views_count)->toBe(1);
});

it('hides drafts and scheduled posts from readers but not from moderators', function () {
    $draft = Post::factory()->draft()->create();
    $scheduled = Post::factory()->scheduled()->create();

    $this->get(route('blog.show', $draft))->assertForbidden();
    $this->actingAs(userWithRole())->get(route('blog.show', $scheduled))->assertForbidden();

    $this->actingAs(userWithRole('moderator'))->get(route('blog.show', $draft))->assertOk()
        ->assertSee(__('This post is a draft and is not visible to readers.'));
});

it('filters by tag and search and shows the featured post first', function () {
    Post::factory()->create(['title' => 'Laravel Notları', 'tags' => ['laravel']]);
    Post::factory()->create(['title' => 'Tasarım Rehberi', 'tags' => ['tasarim']]);
    Post::factory()->create(['title' => 'Büyük Duyuru', 'featured' => true, 'tags' => ['duyuru']]);

    $this->get(route('blog.index', ['tag' => 'laravel']))->assertSee('Laravel Notları')->assertDontSee('Tasarım Rehberi');
    $this->get(route('blog.index', ['q' => 'Rehber']))->assertSee('Tasarım Rehberi')->assertDontSee('Laravel Notları');
    $this->get(route('blog.index'))->assertSeeInOrder(['Büyük Duyuru', 'Laravel Notları']);
});

it('sanitizes markdown in post bodies', function () {
    $post = Post::factory()->create(['body' => "# Başlık\n\n<script>alert(1)</script>"]);

    $this->get(route('blog.show', $post))->assertOk()->assertSee('<h1>Başlık</h1>', false)->assertDontSee('<script>alert(1)</script>', false);
});

it('serves an RSS feed of live posts', function () {
    Post::factory()->create(['title' => 'Feed Yazısı']);
    Post::factory()->draft()->create(['title' => 'Gizli Yazı']);

    $response = $this->get(route('blog.feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
    $xml = simplexml_load_string($response->getContent());

    expect($xml)->not->toBeFalse()
        ->and((string) $xml->channel->item[0]->title)->toBe('Feed Yazısı')
        ->and(count($xml->channel->item))->toBe(1);
});

it('restricts the blog studio to moderators', function () {
    $post = Post::factory()->create();

    foreach ([userWithRole(), userWithRole('instructor'), userWithRole('evaluator')] as $user) {
        $this->actingAs($user)->get(route('studio.posts.index'))->assertForbidden();
        $this->actingAs($user)->post(route('studio.posts.store'), ['title' => 'X'])->assertForbidden();
        $this->actingAs($user)->delete(route('studio.posts.destroy', $post))->assertForbidden();
    }
});

it('lets a moderator create, edit and delete a post with a cover image', function () {
    Storage::fake('public');
    $moderator = userWithRole('moderator');
    $this->actingAs($moderator);

    $this->post(route('studio.posts.store'), [
        'title' => 'Yeni Dönem Başlıyor',
        'excerpt' => 'Kısa özet',
        'body' => 'İçerik',
        'tags' => 'duyuru, eğitim, duyuru',
        'published' => 1,
        'featured' => 0,
        'cover' => UploadedFile::fake()->image('kapak.jpg'),
    ])->assertRedirect();

    $post = Post::first();
    expect($post->slug)->toBe('yeni-donem-basliyor')
        ->and($post->tags)->toBe(['duyuru', 'eğitim'])
        ->and($post->author_id)->toBe($moderator->id)
        ->and($post->isLive())->toBeTrue();
    Storage::disk('public')->assertExists($post->cover_image);

    // Title changes keep the permalink.
    $this->put(route('studio.posts.update', $post), ['title' => 'Yeni Başlık', 'published' => 0, 'remove_cover' => 1])->assertRedirect();
    $post->refresh();
    expect($post->slug)->toBe('yeni-donem-basliyor')->and($post->published)->toBeFalse()->and($post->cover_image)->toBeNull();

    $this->delete(route('studio.posts.destroy', $post))->assertRedirect(route('studio.posts.index'));
    expect(Post::count())->toBe(0);
});

it('schedules posts with a future publish date', function () {
    $this->actingAs(userWithRole('moderator'))->post(route('studio.posts.store'), [
        'title' => 'Yakında', 'published' => 1, 'published_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
    ]);

    $post = Post::first();
    expect($post->isScheduled())->toBeTrue();
    auth()->logout();
    $this->get(route('blog.index'))->assertDontSee('Yakında');
});

it('can be switched off in settings', function () {
    app(Settings::class)->set(['show_blog' => false]);

    $this->get(route('blog.index'))->assertNotFound();
    $this->get(route('blog.feed'))->assertNotFound();
});
