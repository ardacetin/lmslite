<?php

use App\Enums\HomeBlockType;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\HomeBlock;
use App\Models\HomeSlide;
use App\Models\Post;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('shows the starter slider and sections before an admin edits them', function () {
    Course::factory()->withLessons()->create(['title' => 'Popüler Eğitim']);
    Post::factory()->create(['title' => 'Bir Blog Yazısı']);

    $this->get(route('home'))->assertOk()
        ->assertSee('Kendi hızınızda yeni beceriler kazanın')
        ->assertSee('Popüler Eğitim')
        ->assertSee('Bir Blog Yazısı')
        ->assertSee('Bugün öğrenmeye başlayın');

    expect(HomeSlide::count())->toBe(0); // nothing is written until the editor is opened
});

it('saves the starter content when an admin opens the editor', function () {
    $this->actingAs(userWithRole('admin'))->get(route('studio.home.index'))->assertOk()->assertSee('Kendi hızınızda yeni beceriler kazanın');

    expect(HomeSlide::count())->toBe(3)->and(HomeBlock::count())->toBe(9);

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

    $this->get(route('home'))->assertSee('Harika bir eğitimdi!');

    HomeBlock::create(['type' => HomeBlockType::Stats, 'title' => 'Rakamlarla platformumuz', 'background' => 'muted']);
    app(Settings::class)->set(['home_initialized' => true]);
    $this->get(route('home'))->assertSee('Rakamlarla platformumuz');
});

it('resets to the starter content', function () {
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.home.index'));
    HomeBlock::query()->delete();
    HomeBlock::create(['type' => HomeBlockType::Text, 'title' => 'Geçici', 'background' => 'default']);

    $this->post(route('studio.home.reset'))->assertRedirect();

    expect(HomeBlock::where('title', 'Geçici')->exists())->toBeFalse()->and(HomeBlock::count())->toBe(9);
});

it('shows a live proof strip under the slider that admins can switch off', function () {
    Course::factory()->count(2)->create();
    userWithRole();

    $this->get(route('home'))->assertOk()->assertSee('Rakamlarla platform')->assertSeeText('2 eğitim');

    $this->actingAs(userWithRole('admin'))->put(route('studio.home.options'), ['home_show_proof' => '0'])->assertRedirect();
    auth()->logout();

    $this->get(route('home'))->assertDontSeeText('2 eğitim');
});

it('renders the tagline, steps and FAQ sections with FAQ structured data', function () {
    $html = $this->get(route('home'))->assertOk()
        ->assertSeeText('Her gün biraz daha ilerleyin.')
        ->assertSee('Üç adımda öğrenmeye başlayın')
        ->assertSee('Eğitimler ücretli mi?')
        ->getContent();

    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $schema = collect($m[1])->map(fn ($json) => json_decode($json, true))->firstWhere('@type', 'FAQPage');
    expect($schema['@type'] ?? null)->toBe('FAQPage')
        ->and($schema['mainEntity'][0]['name'])->toBe('Eğitimler ücretli mi?');
});

it('escapes FAQ content inside the structured data', function () {
    app(Settings::class)->set(['home_initialized' => true]);
    HomeBlock::create(['type' => HomeBlockType::Faq, 'background' => 'default', 'items' => [['title' => 'Soru </script><script>alert(1)</script>', 'text' => 'Cevap']]]);

    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->not->toContain('</script><script>alert(1)');
});

it('lets an admin create tagline, steps and FAQ sections', function () {
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.home.index'));
    $this->get(route('studio.home.blocks.create', ['type' => 'faq']))->assertOk()->assertSee(__('Add question'));

    $this->post(route('studio.home.blocks.store'), ['type' => 'tagline', 'background' => 'default', 'title' => "Birinci satır\nİkinci satır", 'is_active' => '1'])->assertRedirect();
    $this->post(route('studio.home.blocks.store'), ['type' => 'tagline', 'background' => 'default', 'title' => ''])->assertSessionHasErrors('title');

    $this->post(route('studio.home.blocks.store'), ['type' => 'steps', 'background' => 'default', 'title' => 'Adımlar', 'is_active' => '1', 'items' => [
        ['title' => 'Kaydol', 'text' => 'Bir dakika sürer', 'icon' => 'ri-star-line'],
        ['title' => '', 'text' => 'boş başlık atlanır'],
    ]])->assertRedirect();
    $this->post(route('studio.home.blocks.store'), ['type' => 'faq', 'background' => 'default', 'title' => 'SSS', 'is_active' => '1', 'items' => [
        ['title' => 'Soru bir?', 'text' => str_repeat('Uzun cevap. ', 40)],
    ]])->assertRedirect();

    // MySQL stores JSON object keys in its own order, so compare without key order.
    expect(HomeBlock::where('title', 'Adımlar')->first()->items)->toEqual([['title' => 'Kaydol', 'text' => 'Bir dakika sürer']])
        ->and(HomeBlock::where('title', 'SSS')->first()->items[0]['title'])->toBe('Soru bir?');

    $this->get(route('home'))->assertSeeText('İkinci satır')->assertSee('Soru bir?')->assertSee('Kaydol');
});

it('adds the tagline and FAQ to a homepage that was already saved', function () {
    $this->actingAs(userWithRole('admin'))->get(route('studio.home.index'));
    HomeBlock::whereIn('type', ['tagline', 'faq'])->delete();

    (require database_path('migrations/2026_12_02_230000_add_tagline_and_faq_home_blocks.php'))->up();

    $types = HomeBlock::orderBy('position')->pluck('type')->map->value->all();
    expect($types)->toContain('tagline', 'faq')
        ->and(array_search('tagline', $types))->toBe(array_search('courses', $types) + 1)
        ->and(end($types))->toBe('cta')
        ->and($types[count($types) - 2])->toBe('faq');
});

it('hides homepage buttons that lead to a switched-off page', function () {
    app(Settings::class)->set(['show_batches' => false]);

    $this->get(route('home'))->assertOk()
        ->assertDontSee('href="/batches"', false)
        ->assertDontSee('Yaklaşan grupları gör')
        ->assertSee('Eğitimleri keşfet');
});

it('gives visitors a landing layout with a top bar and footer instead of the portal sidebar', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('id="public-menu"', false)
        ->assertSee('<footer', false)
        ->assertSee('href="#main"', false)
        ->assertSee(route('register'))
        ->assertDontSee('<aside', false);

    // Other public pages share the same shell for visitors.
    $this->get(route('courses.index'))->assertOk()->assertSee('id="public-menu"', false)->assertDontSee('<aside', false);
});

it('keeps the portal layout with the sidebar for signed-in users', function () {
    $this->actingAs(userWithRole())->get(route('home'))->assertOk()
        ->assertSee('<aside', false)
        ->assertDontSee('id="public-menu"', false);
});

it('follows the settings in the visitor navigation', function () {
    app(Settings::class)->set(['show_blog' => false, 'show_programs' => false, 'allow_signup' => false]);

    $this->get(route('home'))->assertOk()
        ->assertDontSee('href="'.route('blog.index').'"', false)
        ->assertDontSee('href="'.route('programs.index').'"', false)
        ->assertDontSee(__('Sign up free'))
        ->assertSee('href="'.route('courses.index').'"', false);
});

it('opens the sidebar account menu upwards so it stays on screen', function () {
    $this->actingAs(userWithRole())->get(route('dashboard'))->assertOk()->assertSee('bottom-full mb-1.5', false);
});

it('leaves out the latest posts section while the blog has no published posts', function () {
    app(Settings::class)->set(['home_initialized' => true, 'show_blog' => true]);
    HomeBlock::create(['type' => HomeBlockType::Posts, 'title' => 'Blogdan son yazılar', 'background' => 'default']);
    Post::factory()->create(['title' => 'Taslak yazı', 'published' => false]);

    $this->get(route('home'))->assertOk()->assertDontSee('Blogdan son yazılar')->assertDontSee(__('No posts yet'));

    Post::factory()->create(['title' => 'Yayındaki yazı', 'published' => true, 'published_at' => now()->subDay()]);
    $this->get(route('home'))->assertOk()->assertSee('Blogdan son yazılar')->assertSee('Yayındaki yazı');
});
