<?php

use App\Mail\TemplateMail;
use App\Models\Course;
use App\Services\CertificateService;
use App\Support\Brand;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('public'));

function saveSettings(object $test, array $data)
{
    return $test->actingAs(userWithRole('admin'))->put(route('studio.settings.update'), array_merge(['site_name' => 'Akademi', 'default_locale' => 'tr'], $data));
}

it('keeps BoardUI blue untouched by default', function () {
    expect(Brand::color())->toBe(Brand::DEFAULT)->and(Brand::css())->toBe('')
        ->and(Brand::palette()[600])->toBe('#2563eb');

    $this->get(route('home'))->assertOk()->assertDontSee('--color-accent-600:', false);
});

it('builds an ordered 50–950 ramp around the chosen colour', function (string $hex) {
    $palette = Brand::palette($hex);
    expect(array_keys($palette))->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950]);

    $lightness = array_map(fn ($c) => Brand::hexToOklch($c)[0], $palette);
    $sorted = $lightness;
    rsort($sorted);
    expect(array_values($lightness))->toBe($sorted);
    foreach ($palette as $c) {
        expect($c)->toMatch('/^#[0-9a-f]{6}$/');
    }
})->with(['#16a34a', '#e11d48', '#facc15', '#171717', '#0a1f44', '#ffffff']);

it('uses every preset colour as the 600 stop unchanged', function () {
    foreach (array_keys(Brand::PRESETS) as $hex) {
        expect(Brand::palette($hex)[600])->toBe($hex);
    }
});

it('darkens very light colours so white button text stays readable', function () {
    [$l] = Brand::hexToOklch(Brand::palette('#facc15')[600]);
    expect($l)->toBeLessThanOrEqual(0.671);
});

it('lets admins change the main colour from the settings page', function () {
    saveSettings($this, ['brand_color' => '#16A34A'])->assertSessionHasNoErrors();

    expect(setting('brand_color'))->toBe('#16a34a');
    $this->get(route('home'))->assertOk()
        ->assertSee('--color-accent-600:#16a34a', false)
        ->assertSee('<meta name="theme-color" content="#16a34a">', false);
    $this->get(route('studio.settings.edit'))->assertOk()->assertSee(__('Main colour'));

    // Choosing the default colour again clears the override.
    saveSettings($this, ['brand_color' => Brand::DEFAULT]);
    expect(setting('brand_color'))->toBeNull();

    saveSettings($this, ['brand_color' => 'red; } body { display:none'])->assertSessionHasErrors('brand_color');
});

it('uploads a logo and favicon and can hide the site name', function () {
    saveSettings($this, [
        'logo' => UploadedFile::fake()->image('logo.png', 240, 56),
        'favicon' => UploadedFile::fake()->image('icon.png', 64, 64),
        'logo_show_name' => 0,
    ])->assertSessionHasNoErrors();

    $logo = setting('logo');
    $favicon = setting('favicon');
    Storage::disk('public')->assertExists([$logo, $favicon]);

    auth()->logout();
    $this->get(route('login'))->assertOk()
        ->assertSee(Storage::disk('public')->url($logo), false)
        ->assertSee('<link rel="icon" href="'.Storage::disk('public')->url($favicon).'">', false)
        ->assertSee('<span class="sr-only">Akademi</span>', false);

    saveSettings($this, ['remove_logo' => 1, 'remove_favicon' => 1, 'logo_show_name' => 1]);
    Storage::disk('public')->assertMissing([$logo, $favicon]);
    expect(setting('logo'))->toBeNull()->and(setting('favicon'))->toBeNull();
});

it('rejects files that are not images', function () {
    saveSettings($this, ['logo' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml')])->assertSessionHasErrors('logo');
    saveSettings($this, ['favicon' => UploadedFile::fake()->create('x.php', 1, 'text/x-php')])->assertSessionHasErrors('favicon');
});

it('uses the brand colour and logo in emails', function () {
    app(Settings::class)->set(['brand_color' => '#16a34a', 'logo' => UploadedFile::fake()->image('l.png')->store('branding', 'public')]);

    $html = (new TemplateMail('Konu', '[Bağlantı](https://example.test)'))->render();

    expect($html)->toContain('.content a { color:#16a34a; }')
        ->toContain(Storage::disk('public')->url(setting('logo')))
        ->not->toContain('#2563eb');
});

it('uses the brand colour and logo on certificates', function () {
    app(Settings::class)->set(['brand_color' => '#e11d48', 'logo' => UploadedFile::fake()->image('l.png', 200, 50)->store('branding', 'public')]);
    $certificate = app(CertificateService::class)->issue(userWithRole(), Course::factory()->create());

    $html = view('certificates.pdf', ['certificate' => $certificate])->render();
    expect($html)->toContain('border: 2px solid #e11d48')->toContain(Storage::disk('public')->path(setting('logo')));

    expect(app(CertificateService::class)->pdf($certificate)->output())->toStartWith('%PDF');
});

it('shows a separate logo in dark mode', function () {
    saveSettings($this, [
        'logo' => UploadedFile::fake()->image('logo.png', 240, 56),
        'logo_dark' => UploadedFile::fake()->image('logo-dark.png', 240, 56),
    ])->assertSessionHasNoErrors();

    $light = Storage::disk('public')->url(setting('logo'));
    $dark = Storage::disk('public')->url(setting('logo_dark'));
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect($html)->toContain('src="'.$light.'" alt="Akademi" class="h-7 w-auto max-w-40 object-contain dark:hidden"')
        ->toContain('src="'.$dark.'" alt="Akademi" class="h-7 w-auto max-w-40 object-contain hidden dark:block"');
    $this->get(route('studio.settings.edit'))->assertSee($dark, false);

    $path = setting('logo_dark');
    saveSettings($this, ['remove_logo_dark' => 1]);
    Storage::disk('public')->assertMissing($path);
    expect(setting('logo_dark'))->toBeNull()
        ->and($this->get(route('home'))->getContent())->not->toContain($dark)->toContain('src="'.$light.'" alt="Akademi" class="h-7 w-auto max-w-40 object-contain"');
});

it('shows the default mark in light mode when only a dark logo is uploaded', function () {
    saveSettings($this, ['logo_dark' => UploadedFile::fake()->image('logo-dark.png')]);

    $this->get(route('home'))->assertOk()
        ->assertSee('shadow-nav-selected dark:hidden', false)
        ->assertSee('hidden dark:block', false);
});

it('accepts only images as the dark mode logo', function () {
    saveSettings($this, ['logo_dark' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml')])->assertSessionHasErrors('logo_dark');
});

it('shows only the logo once one is uploaded, unless the name is switched on', function () {
    app(Settings::class)->set(['site_name' => 'TAPV Akademi', 'logo' => UploadedFile::fake()->image('l.png')->store('branding', 'public')]);

    $this->get(route('login'))->assertOk()->assertSee('<span class="sr-only">TAPV Akademi</span>', false);

    app(Settings::class)->set(['logo_show_name' => true]);
    $this->get(route('login'))->assertOk()->assertDontSee('<span class="sr-only">TAPV Akademi</span>', false);
});
