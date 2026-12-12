<?php

use App\Models\Page;

beforeEach(function () {
    $this->admin = userWithRole('admin');
});

it('lets an admin create a page that opens at its own address', function () {
    $this->actingAs($this->admin)->post(route('studio.pages.store'), [
        'title' => 'Hakkımızda', 'body' => "## Biz kimiz\n\nMerhaba **dünya**.", 'menu' => 'header', 'published' => '1',
    ])->assertRedirect();

    $page = Page::firstOrFail();
    expect($page->slug)->toBe('hakkimizda')->and($page->url())->toBe(url('/hakkimizda'));

    auth()->logout();
    $this->get('/hakkimizda')->assertOk()->assertSee('Biz kimiz')->assertSee('<strong>dünya</strong>', false);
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
    $this->actingAs($this->admin)->post(route('studio.pages.store'), ['title' => 'Kurslar', 'slug' => 'courses', 'menu' => 'none'])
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

    $this->actingAs($this->admin)->put(route('studio.pages.update', $second), ['title' => 'Bize ulaşın', 'slug' => 'iletisim', 'menu' => 'none'])
        ->assertSessionHasErrors('slug');
    $this->actingAs($this->admin)->put(route('studio.pages.update', $second), ['title' => 'Bize ulaşın', 'slug' => 'Bize Ulaşın', 'menu' => 'footer', 'published' => '1'])
        ->assertRedirect(route('studio.pages.edit', 'bize-ulasin'));

    expect($second->fresh())->slug->toBe('bize-ulasin')->title->toBe('Bize ulaşın')->menu->toBe('footer');
    expect($first->fresh()->slug)->toBe('iletisim');
});

it('reorders and deletes pages', function () {
    $a = Page::create(['title' => 'A', 'position' => 1]);
    $b = Page::create(['title' => 'B', 'position' => 2]);

    $this->actingAs($this->admin)->post(route('studio.pages.move', $b), ['direction' => 'up'])->assertRedirect();
    expect($b->fresh()->position)->toBeLessThan($a->fresh()->position);

    $this->actingAs($this->admin)->delete(route('studio.pages.destroy', $a))->assertRedirect(route('studio.pages.index'));
    expect(Page::count())->toBe(1);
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
    $this->actingAs(userWithRole('instructor'))->post(route('studio.pages.store'), ['title' => 'X', 'menu' => 'none'])->assertForbidden();
});

it('lists published pages in the sitemap', function () {
    Page::create(['title' => 'Hakkımızda']);
    Page::create(['title' => 'Taslak', 'published' => false]);

    $this->get(route('sitemap'))->assertOk()->assertSee(url('/hakkimizda'))->assertDontSee(url('/taslak'));
});
