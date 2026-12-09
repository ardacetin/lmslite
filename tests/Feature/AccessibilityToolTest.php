<?php

use App\Support\Settings;

it('is off by default', function () {
    expect(setting('accessibility_widget'))->toBeFalse();

    $this->get(route('home'))->assertOk()->assertDontSee('id="a11y-panel"', false)->assertDontSee("localStorage.getItem('a11y')", false);
});

it('shows the tool on every layout once an admin switches it on', function () {
    $this->actingAs(userWithRole('admin'))->put(route('studio.settings.update'), [
        'site_name' => 'LMSLite', 'default_locale' => 'tr', 'accessibility_widget' => '1',
    ])->assertSessionHasNoErrors();

    expect(app(Settings::class)->get('accessibility_widget'))->toBeTrue();

    // Signed-in portal, visitor landing shell and the auth pages.
    $this->get(route('home'))->assertOk()->assertSee('id="a11y-panel"', false)->assertSee("localStorage.getItem('a11y')", false);
    auth()->logout();
    $this->get(route('home'))->assertOk()->assertSee('id="a11y-panel"', false)->assertSee(__('Bright high contrast'))->assertSee(__('Text magnifier'))->assertSee('data-a11y-flag="magnifier"', false);
    $this->get(route('login'))->assertOk()->assertSee('id="a11y-panel"', false);
});

it('can be switched off again', function () {
    app(Settings::class)->set(['accessibility_widget' => true]);

    $this->actingAs(userWithRole('admin'))->put(route('studio.settings.update'), [
        'site_name' => 'LMSLite', 'default_locale' => 'tr', 'accessibility_widget' => '0',
    ])->assertSessionHasNoErrors();

    $this->get(route('home'))->assertDontSee('id="a11y-panel"', false);
});
