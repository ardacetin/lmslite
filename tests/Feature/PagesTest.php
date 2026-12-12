<?php

use App\Models\Page;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = userWithRole('admin');
});

function pageForm(array $data = []): array
{
    return $data + ['template' => 'default', 'visibility' => 'public', 'menu' => 'none', 'intent' => 'publish'];
}

it('lets an admin create a page that opens at its own address', function () {
    $this->actingAs($this->admin)->post(route('studio.pages.store'), pageForm([
        'title' => 'Hakkımızda', 'body' => '<h2>Biz kimiz</h2><p>Merhaba <strong>dünya</strong>.</p><script>alert(1)</script>', 'menu' => 'header',
    ]))->assertRedirect();

    $page = Page::firstOrFail();
    expect($page->slug)->toBe('hakkimizda')->and($page->url())->toBe(url('/hakkimizda'));

    auth()->logout();
    $this->get('/hakkimizda')->assertOk()->assertSee('Biz kimiz')->assertSee('<strong>dünya</strong>', false)->assertDontSee('alert(1)', false);
});

it('shows pages in the menus the admin chose, in order', function () {
    Page::create(['title' => 'İletişim', 'body' => 'x', 'menu' => 'both', 'position' => 2]);
    Page::create(['title' => 'Hakkımızda', 'body' => 'x', 'menu' => 'header', 'menu_label' => 'Biz', 'position' => 1]);
    Page::create(['title' => 'KVKK Aydınlatma', 'body' => 'x', 'menu' => 'footer', 'position' => 3]);
    Page::create(['title' => 'Gizli Sayfa', 'body' => 'x', 'menu' => 'none']);
    Page::create(['title' => 'Taslak', 'body' => 'x', 'menu' => 'both', 'published' => false]);

    $html = $this->get(route('courses.index'))->assertOk()->getContent();
    $nav = str($html)->between('aria-label="'.__('Main').'"', '</nav>');
    $footer = str($html)->after('<footer');

    expect((string) $nav)->toContain('Biz')->toContain('İletişim')->not->toContain('KVKK Aydınlatma')->not->toContain('Gizli Sayfa')->not->toContain('Taslak')
        ->and(strpos($nav, 'Biz') < strpos($nav, 'İletişim'))->toBeTrue()
        ->and((string) $footer)->toContain('İletişim')->toContain('KVKK Aydınlatma')->not->toContain('Gizli Sayfa')->not->toContain('Taslak');

    // Pages that are not in a menu still open by their address.
    $this->get('/gizli-sayfa')->assertOk();
    // Signed-in users see header pages in the sidebar too.
    $this->actingAs($this->admin)->get(route('dashboard'))->assertSee('Biz')->assertSee('KVKK Aydınlatma');
});

it('hides drafts from everyone but admins', function () {
    Page::create(['title' => 'Taslak', 'body' => 'Henüz hazır değil', 'published' => false]);

    $this->get('/taslak')->assertNotFound();
    $this->actingAs(userWithRole('student'))->get('/taslak')->assertNotFound();
    $this->actingAs($this->admin)->get('/taslak')->assertOk()->assertSee('Henüz hazır değil');
});

it('never lets a page take over another part of the site', function () {
    $this->actingAs($this->admin)->post(route('studio.pages.store'), pageForm(['title' => 'Kurslar', 'slug' => 'courses']))
        ->assertSessionHasErrors('slug');

    // A title that matches an existing address gets a different slug.
    $page = Page::create(['title' => 'Login']);
    expect($page->slug)->toBe('login-page');

    auth()->logout();
    $this->get('/login')->assertOk()->assertDontSee('login-page');
    $this->get('/does-not-exist')->assertNotFound();
    $this->get('/some/nested/path')->assertNotFound();
});

it('keeps slugs unique and lets the admin rename the address', function () {
    $first = Page::create(['title' => 'İletişim']);
    $second = Page::create(['title' => 'İletişim']);
    expect($second->slug)->toBe('iletisim-2');

    $this->actingAs($this->admin)->put(route('studio.pages.update', $second), pageForm(['title' => 'Bize ulaşın', 'slug' => 'iletisim']))
        ->assertSessionHasErrors('slug');
    $this->actingAs($this->admin)->put(route('studio.pages.update', $second), pageForm(['title' => 'Bize ulaşın', 'slug' => 'Bize Ulaşın', 'menu' => 'footer']))
        ->assertRedirect(route('studio.pages.edit', 'bize-ulasin'));

    expect($second->fresh())->slug->toBe('bize-ulasin')->title->toBe('Bize ulaşın')->menu->toBe('footer');
    expect($first->fresh()->slug)->toBe('iletisim');
});

it('reorders pages and moves deleted ones to the trash', function () {
    $a = Page::create(['title' => 'A', 'position' => 1]);
    $b = Page::create(['title' => 'B', 'position' => 2]);

    $this->actingAs($this->admin)->post(route('studio.pages.move', $b), ['direction' => 'up'])->assertRedirect();
    expect($b->fresh()->position)->toBeLessThan($a->fresh()->position);

    $this->actingAs($this->admin)->delete(route('studio.pages.destroy', $a))->assertRedirect(route('studio.pages.index'));
    expect(Page::count())->toBe(1)->and(Page::onlyTrashed()->count())->toBe(1);
    $this->get('/a')->assertNotFound();
});

it('offers templates and lists pages in the studio', function () {
    $this->actingAs($this->admin)->get(route('studio.pages.index'))->assertOk()->assertSee(__('No pages yet'));
    $this->actingAs($this->admin)->get(route('studio.pages.create', ['template' => 'contact']))->assertOk()->assertSee(__('Contact'));

    Page::create(['title' => 'Hakkımızda', 'menu' => 'header']);
    $this->actingAs($this->admin)->get(route('studio.pages.index'))->assertOk()->assertSee('Hakkımızda')->assertSee('/hakkimizda');
    $this->actingAs($this->admin)->get(route('studio.pages.edit', 'hakkimizda'))->assertOk();
});

it('keeps the studio for admins only', function () {
    $this->actingAs(userWithRole('instructor'))->get(route('studio.pages.index'))->assertForbidden();
    $this->actingAs(userWithRole('instructor'))->post(route('studio.pages.store'), pageForm(['title' => 'X']))->assertForbidden();
    $this->actingAs(userWithRole('instructor'))->post(route('studio.pages.bulk'), ['action' => 'trash', 'ids' => [1]])->assertForbidden();
});

it('lists published pages in the sitemap', function () {
    Page::create(['title' => 'Hakkımızda']);
    Page::create(['title' => 'Taslak', 'published' => false]);

    $this->get(route('sitemap'))->assertOk()->assertSee(url('/hakkimizda'))->assertDontSee(url('/taslak'));
});

it('nests pages under a parent and keeps addresses in step', function () {
    $parent = Page::create(['title' => 'Kurumsal']);
    $child = Page::create(['title' => 'Ekibimiz', 'parent_id' => $parent->id, 'body' => '<p>Ekip</p>']);
    expect($child->path)->toBe('kurumsal/ekibimiz')->and($child->url())->toBe(url('/kurumsal/ekibimiz'));

    $this->get('/kurumsal/ekibimiz')->assertOk()->assertSee('Ekip')->assertSee('Kurumsal');
    $this->get('/ekibimiz')->assertNotFound();

    $this->actingAs($this->admin)->put(route('studio.pages.update', $parent), pageForm(['title' => 'Kurumsal', 'slug' => 'hakkimizda']))->assertRedirect();
    expect($child->fresh()->path)->toBe('hakkimizda/ekibimiz');

    // A page cannot move under its own subpage.
    $this->actingAs($this->admin)->put(route('studio.pages.update', $parent->fresh()), pageForm(['title' => 'Kurumsal', 'parent_id' => $child->id]))
        ->assertSessionHasErrors('parent_id');
});

it('shows subpages in a dropdown under their parent in the top menu', function () {
    $parent = Page::create(['title' => 'Kurumsal', 'menu' => 'header']);
    Page::create(['title' => 'Ekibimiz', 'parent_id' => $parent->id, 'menu' => 'header']);

    $nav = (string) str($this->get(route('courses.index'))->getContent())->between('aria-label="'.__('Main').'"', '</nav>');
    expect($nav)->toContain(__(':page submenu', ['page' => 'Kurumsal']))->toContain(url('/kurumsal/ekibimiz'));
});

it('saves drafts and schedules pages for later', function () {
    $this->actingAs($this->admin)->post(route('studio.pages.store'), pageForm(['title' => 'Taslak sayfa', 'intent' => 'draft']));
    expect(Page::where('title', 'Taslak sayfa')->first())->published->toBeFalse()->status()->toBe('draft');

    $this->actingAs($this->admin)->post(route('studio.pages.store'), pageForm(['title' => 'Yakında', 'published_at' => now()->addDay()->format('Y-m-d\TH:i')]))
        ->assertSessionHas('success');
    $page = Page::where('title', 'Yakında')->first();
    expect($page->status())->toBe('scheduled');

    auth()->logout();
    $this->get('/yakinda')->assertNotFound();
    $this->travel(2)->days();
    $this->get('/yakinda')->assertOk();
});

it('keeps members-only pages for signed-in users', function () {
    Page::create(['title' => 'Üye Rehberi', 'visibility' => 'members', 'menu' => 'header', 'body' => '<p>Gizli rehber</p>']);

    $this->get('/uye-rehberi')->assertRedirect(route('login'));
    $this->get(route('courses.index'))->assertDontSee('Üye Rehberi');
    $this->actingAs(userWithRole('student'))->get('/uye-rehberi')->assertOk()->assertSee('Gizli rehber');
});

it('asks for the password of a protected page', function () {
    $this->actingAs($this->admin)->post(route('studio.pages.store'), pageForm(['title' => 'Özel', 'visibility' => 'password', 'password' => 'gizli123', 'body' => '<p>Özel içerik</p>']));
    $page = Page::where('title', 'Özel')->firstOrFail();
    expect($page->password)->not->toBe('gizli123');

    auth()->logout();
    $this->get('/ozel')->assertOk()->assertSee(__('This page is protected. Enter the password to read it.'))->assertDontSee('Özel içerik');
    $this->from('/ozel')->post(route('pages.unlock', $page), ['password' => 'yanlis'])->assertSessionHasErrors('password');
    $this->post(route('pages.unlock', $page), ['password' => 'gizli123'])->assertRedirect(url('/ozel'));
    $this->get('/ozel')->assertOk()->assertSee('Özel içerik');

    // Changing the password locks the page again.
    $page->forceFill(['password' => 'yenisifre'])->save();
    $this->get('/ozel')->assertDontSee('Özel içerik');
});

it('restores pages from the trash and deletes them permanently', function () {
    $parent = Page::create(['title' => 'Üst']);
    $child = Page::create(['title' => 'Alt', 'parent_id' => $parent->id]);

    $this->actingAs($this->admin)->delete(route('studio.pages.destroy', $parent));
    $this->get(route('studio.pages.index', ['status' => 'trash']))->assertOk()->assertSee('Üst');

    $this->post(route('studio.pages.restore', 'ust'))->assertRedirect();
    expect($parent->fresh())->trashed()->toBeFalse()->published->toBeFalse();

    $parent->delete();
    $this->delete(route('studio.pages.force-delete', 'ust'))->assertRedirect();
    expect(Page::withTrashed()->find($parent->id))->toBeNull()
        ->and($child->fresh())->parent_id->toBeNull()->path->toBe('alt');
});

it('applies bulk actions', function () {
    $a = Page::create(['title' => 'A']);
    $b = Page::create(['title' => 'B']);

    $this->actingAs($this->admin)->post(route('studio.pages.bulk'), ['action' => 'draft', 'ids' => [$a->id, $b->id]])->assertRedirect();
    expect($a->fresh()->published)->toBeFalse()->and($b->fresh()->published)->toBeFalse();

    $this->post(route('studio.pages.bulk'), ['action' => 'trash', 'ids' => [$a->id]]);
    expect($a->fresh()->trashed())->toBeTrue();
    $this->post(route('studio.pages.bulk'), ['action' => 'delete', 'ids' => [$a->id]]);
    expect(Page::withTrashed()->find($a->id))->toBeNull();

    $this->post(route('studio.pages.bulk'), ['action' => 'publish', 'ids' => []])->assertSessionHasErrors('ids');
});

it('duplicates a page as a draft', function () {
    $page = Page::create(['title' => 'Kaynak', 'menu' => 'header', 'body' => '<p>Metin</p>']);

    $this->actingAs($this->admin)->post(route('studio.pages.duplicate', $page))->assertRedirect();
    $copy = Page::where('title', __(':title (copy)', ['title' => 'Kaynak']))->firstOrFail();
    expect($copy)->published->toBeFalse()->menu->toBe('none')->body->toBe('<p>Metin</p>')
        ->and($copy->slug)->not->toBe($page->slug);
});

it('keeps revisions and restores an older one', function () {
    $this->actingAs($this->admin)->post(route('studio.pages.store'), pageForm(['title' => 'Sürümlü', 'body' => '<p>İlk metin</p>']));
    $page = Page::where('title', 'Sürümlü')->firstOrFail();
    $this->put(route('studio.pages.update', $page), pageForm(['title' => 'Sürümlü', 'body' => '<p>İkinci metin</p>']));
    // Saving without changes does not add a revision.
    $this->put(route('studio.pages.update', $page), pageForm(['title' => 'Sürümlü', 'body' => '<p>İkinci metin</p>']));

    expect($page->revisions()->count())->toBe(2);
    $this->get(route('studio.pages.revisions', $page))->assertOk()->assertSee('İlk metin');

    $first = $page->revisions()->reorder()->oldest('id')->first();
    $this->post(route('studio.pages.revisions.restore', [$page, $first]))->assertRedirect(route('studio.pages.edit', $page));
    expect($page->fresh()->body)->toBe('<p>İlk metin</p>')->and($page->revisions()->count())->toBe(3);
});

it('can replace the homepage with a page', function () {
    $page = Page::create(['title' => 'Karşılama', 'body' => '<p>Hoş geldiniz sayfası</p>']);

    $this->actingAs($this->admin)->post(route('studio.pages.front', $page))->assertSessionHas('success');
    auth()->logout();

    $this->get(route('home'))->assertOk()->assertSee('Hoş geldiniz sayfası');
    $this->get('/karsilama')->assertRedirect(route('home'));
    $this->get(route('sitemap'))->assertDontSee(url('/karsilama'));

    // Trashing it brings the default homepage back.
    $this->actingAs($this->admin)->delete(route('studio.pages.destroy', $page));
    auth()->logout();
    $this->get(route('home'))->assertOk()->assertDontSee('Hoş geldiniz sayfası');
});

it('renders page templates', function () {
    $root = Page::create(['title' => 'Yardım', 'template' => 'sidebar']);
    Page::create(['title' => 'SSS', 'parent_id' => $root->id]);
    Page::create(['title' => 'Kampanya', 'template' => 'blank', 'body' => '<h1>Büyük başlık</h1>']);

    $this->get('/yardim')->assertOk()->assertSee(__('Pages in this section'))->assertSee(url('/yardim/sss'));
    $this->get('/kampanya')->assertOk()->assertSee('<h1>Büyük başlık</h1>', false)->assertDontSee('text-display-4-semibold text-balance', false);
});

it('cleans page HTML but keeps formatting and video embeds', function () {
    $page = Page::create(['title' => 'Biçim', 'body' => '<p style="text-align: center; color: red">Orta</p>'
        .'<div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/abc123" width="640" height="360" onload="x()"></iframe></div>'
        .'<iframe src="https://evil.example/frame"></iframe><a href="javascript:alert(1)">kötü</a><a class="btn" href="https://ornek.com">Kayıt ol</a>']);

    $html = $this->get('/bicim')->assertOk()->getContent();
    expect($html)->toContain('style="text-align: center"')
        ->toContain('src="https://www.youtube-nocookie.com/embed/abc123"')
        ->toContain('data-youtube-video')
        ->toContain('class="btn"')
        ->not->toContain('evil.example')
        ->not->toContain('javascript:alert')
        ->not->toContain('onload=')
        ->not->toContain('color: red');
});

it('uploads images from the editor for studio users only', function () {
    Storage::fake('public');

    $this->actingAs($this->admin)->post(route('studio.editor.images'), ['image' => UploadedFile::fake()->image('foto.png')])
        ->assertOk()->assertJsonStructure(['url']);
    expect(Storage::disk('public')->allFiles('editor'))->toHaveCount(1);

    $this->actingAs($this->admin)->postJson(route('studio.editor.images'), ['image' => UploadedFile::fake()->create('virus.php', 10)])->assertUnprocessable();
    $this->actingAs(userWithRole('student'))->post(route('studio.editor.images'), ['image' => UploadedFile::fake()->image('foto.png')])->assertForbidden();
});
