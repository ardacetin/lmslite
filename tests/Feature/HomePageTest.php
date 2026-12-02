<?php

use App\Enums\HomeBlockType;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\HomeBlock;
use App\Models\HomeSlide;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows the starter slider and sections before an admin edits them', function () {
    Course::factory()->withLessons()->create(['title' => 'Popüler Eğitim']);
    Post::factory()->create(['title' => 'Bir Blog Yazısı']);

    $this->get(route('home'))->assertOk()
        ->assertSee('Öğrenmenin en keyifli hali')
        ->assertSee('Popüler Eğitim')
        ->assertSee('Bir Blog Yazısı')
        ->assertSee('Bugün öğrenmeye başlayın');

    expect(HomeSlide::count())->toBe(0); // nothing is written until the editor is opened
});

it('saves the starter content when an admin opens the editor', function () {
    $this->actingAs(userWithRole('admin'))->get(route('studio.home.index'))->assertOk()->assertSee('Öğrenmenin en keyifli hali');

    expect(HomeSlide::count())->toBe(3)->and(HomeBlock::count())->toBe(8);

    // Opening it again does not duplicate anything.
    $this->get(route('studio.home.index'));
    expect(HomeSlide::count())->toBe(3);
});

it('restricts the homepage editor to admins', function () {
    foreach ([userWithRole(), userWithRole('instructor'), userWithRole('moderator')] as $user) {
        $this->actingAs($user)->get(route('studio.home.index'))->assertForbidden();
        $this->actingAs($user)->post(route('studio.home.slides.store'), ['title' => 'X', 'theme' => 'accent'])->assertForbidden();
    }
});

it('lets an admin manage slides with an image, and hides inactive ones', function () {
    Storage::fake('public');
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.home.index'));
    HomeSlide::query()->delete();

    $this->post(route('studio.home.slides.store'), [
        'title' => 'Kış Kampı', 'subtitle' => 'Kayıtlar açık', 'theme' => 'sunset', 'is_active' => 1,
        'button_label' => 'İncele', 'button_url' => '/batches',
        'image' => UploadedFile::fake()->image('banner.jpg', 1600, 600),
    ])->assertRedirect(route('studio.home.index'));

    $slide = HomeSlide::first();
    Storage::disk('public')->assertExists($slide->image);
    $this->get(route('home'))->assertSee('Kış Kampı')->assertSee('Kayıtlar açık');

    $this->post(route('studio.home.toggle', ['kind' => 'slides', 'id' => $slide->id]));
    $this->get(route('home'))->assertDontSee('Kış Kampı');

    $this->delete(route('studio.home.slides.destroy', $slide->fresh()));
    Storage::disk('public')->assertMissing($slide->image);
});

it('rejects unsafe button links', function (string $url) {
    $this->actingAs(userWithRole('admin'))
        ->post(route('studio.home.slides.store'), ['title' => 'X', 'theme' => 'accent', 'button_label' => 'Tıkla', 'button_url' => $url])
        ->assertSessionHasErrors('button_url');
})->with(['javascript:alert(1)', '//evil.example.com', 'data:text/html,hi']);

it('lets an admin add a text section with markdown and a feature section', function () {
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.home.index'));

    $this->post(route('studio.home.blocks.store'), [
        'type' => 'text', 'title' => 'Hakkımızda', 'body' => "**Biz** bir eğitim platformuyuz.\n\n<script>alert(1)</script>",
        'background' => 'muted', 'is_active' => 1,
    ])->assertRedirect(route('studio.home.index'));

    $this->post(route('studio.home.blocks.store'), [
        'type' => 'features', 'title' => 'Özellikler', 'background' => 'default', 'is_active' => 1,
        'items' => [['icon' => 'ri-rocket-line', 'title' => 'Hızlı', 'text' => 'Çok hızlı'], ['icon' => 'ri-star-line', 'title' => '', 'text' => 'boş']],
    ]);
    expect(HomeBlock::where('title', 'Özellikler')->first()->items)->toHaveCount(1);

    $this->get(route('home'))->assertSee('Hakkımızda')->assertSee('<strong>Biz</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false)->assertSee('ri-rocket-line');
});

it('reorders sections and slides', function () {
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.home.index'));
    $ids = HomeBlock::orderBy('position')->pluck('id')->reverse()->values()->all();

    $this->postJson(route('studio.home.reorder'), ['blocks' => $ids])->assertOk();

    expect(HomeBlock::orderBy('position')->pluck('id')->all())->toBe($ids);
});

it('shows learner reviews and live statistics', function () {
    $course = Course::factory()->create();
    CourseReview::create(['course_id' => $course->id, 'user_id' => userWithRole()->id, 'rating' => 5, 'review' => 'Harika bir eğitimdi!']);

    $this->get(route('home'))->assertSee('Harika bir eğitimdi!')->assertSee('Rakamlarla platformumuz');
});

it('resets to the starter content', function () {
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.home.index'));
    HomeBlock::query()->delete();
    HomeBlock::create(['type' => HomeBlockType::Text, 'title' => 'Geçici', 'background' => 'default']);

    $this->post(route('studio.home.reset'))->assertRedirect();

    expect(HomeBlock::where('title', 'Geçici')->exists())->toBeFalse()->and(HomeBlock::count())->toBe(8);
});
