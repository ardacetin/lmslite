<?php

use App\Support\LegalPages;
use App\Support\Settings;

it('hides legal pages and their links until they have content', function () {
    $this->get('/privacy')->assertNotFound();
    $this->get('/terms')->assertNotFound();

    $this->get(route('home'))->assertOk()->assertDontSee(route('legal.show', 'privacy'));
    $this->get(route('register'))->assertOk()->assertDontSee(route('legal.show', 'terms'));
});

it('lets an admin write the privacy policy and shows it with links in the footer and sign-up form', function () {
    $admin = userWithRole('admin');

    $this->actingAs($admin)->get(route('studio.legal.index'))->assertOk()->assertSee(__('Privacy Policy'))->assertSee(__('Terms of Use'));
    $this->actingAs($admin)->put(route('studio.legal.update', 'privacy'), ['content' => "## Verileriniz\n\nE-posta adresinizi yalnızca bildirimler için kullanırız."])
        ->assertRedirect(route('studio.legal.edit', 'privacy'));

    expect(LegalPages::published('privacy'))->toBeTrue()->and(LegalPages::updatedAt('privacy'))->not->toBeNull();

    auth()->logout();
    $this->get(route('legal.show', 'privacy'))->assertOk()
        ->assertSee('<h2>Verileriniz</h2>', false)
        ->assertSee(__('Privacy Policy'));
    $this->get(route('home'))->assertSee(route('legal.show', 'privacy'))->assertDontSee(route('legal.show', 'terms'));
    $this->get(route('register'))->assertSee(route('legal.show', 'privacy'));
    $this->get(route('legal.show', 'terms'))->assertNotFound();
});

it('strips raw HTML from legal pages', function () {
    LegalPages::save('terms', "Koşullar <script>alert(1)</script>\n\n[link](javascript:alert(1))");

    $this->get(route('legal.show', 'terms'))->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert', false);
});

it('only moves the last updated date when the text changes, and hides a page that is emptied', function () {
    $this->travelTo(now()->subDays(10));
    LegalPages::save('terms', 'Birinci sürüm');
    $first = LegalPages::updatedAt('terms');
    $this->travelBack();

    LegalPages::save('terms', "Birinci sürüm\r\n");
    expect(LegalPages::updatedAt('terms')->equalTo($first))->toBeTrue();

    LegalPages::save('terms', 'İkinci sürüm');
    expect(LegalPages::updatedAt('terms')->gt($first))->toBeTrue();

    LegalPages::save('terms', '');
    expect(LegalPages::published('terms'))->toBeFalse();
    $this->get(route('legal.show', 'terms'))->assertNotFound();
});

it('offers a starter template without saving it, and fills in the site details on display', function () {
    app(Settings::class)->set(['site_name' => 'Akademi', 'contact_email' => null]);

    $this->actingAs(userWithRole('admin'))->get(route('studio.legal.edit', ['privacy', 'template' => 1]))->assertOk()
        ->assertSee('{contact_email}')
        ->assertSee('Akademi');
    expect(LegalPages::published('privacy'))->toBeFalse();

    LegalPages::save('privacy', LegalPages::template('privacy'));
    auth()->logout();
    $this->get(route('legal.show', 'privacy'))->assertOk()->assertSee('Akademi')->assertSee(__('[contact email address]'))->assertDontSee('{site_name}');

    // A contact email added later shows up without editing the text.
    app(Settings::class)->set(['contact_email' => 'kvkk@akademi.test']);
    $this->get(route('legal.show', 'privacy'))->assertSee('kvkk@akademi.test')->assertDontSee('{contact_email}');
});

it('restricts legal page editing to admins', function () {
    foreach ([userWithRole(), userWithRole('instructor'), userWithRole('moderator')] as $user) {
        $this->actingAs($user)->get(route('studio.legal.index'))->assertForbidden();
        $this->actingAs($user)->put(route('studio.legal.update', 'privacy'), ['content' => 'x'])->assertForbidden();
    }
    expect(LegalPages::published('privacy'))->toBeFalse();
});

it('fills only empty legal pages from the template with the artisan command', function () {
    app(Settings::class)->set(['site_name' => 'Akademi']);
    LegalPages::save('terms', 'Kendi koşullarımız');

    $this->artisan('lms:legal-template')->assertSuccessful();

    expect(LegalPages::content('privacy'))->toContain('{site_name}')->toContain('KVKK')
        ->and(LegalPages::rendered('privacy'))->toContain('Akademi')
        ->and(LegalPages::content('terms'))->toBe('Kendi koşullarımız');
});
