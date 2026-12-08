<?php

use App\Mail\TemplateMail;
use App\Models\Course;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\LifecycleMailer;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();
});

/** Sending works, so verification is enforced. */
function enforceVerification(array $extra = []): void
{
    app(Settings::class)->set(array_merge([
        'require_email_verification' => true, 'mail_enabled' => true, 'mail_driver' => 'smtp',
        'mail_host' => 'smtp.example.test', 'mail_from_address' => 'noreply@example.test',
    ], $extra));
}

function signUp(object $test, string $email = 'yeni@example.test'): User
{
    $test->post(route('register'), ['name' => 'Yeni Öğrenci', 'email' => $email, 'password' => 'Parola-12345', 'password_confirmation' => 'Parola-12345']);

    return User::where('email', $email)->firstOrFail();
}

function verificationLink(User $user): string
{
    $mail = Mail::sent(TemplateMail::class, fn (TemplateMail $m) => $m->hasTo($user->email) && str_contains($m->bodyMarkdown, '/email/verify/'))->last();
    expect($mail)->not->toBeNull();
    preg_match('#\((https?://[^)\s]+/email/verify/[^)\s]+)\)#', $mail->bodyMarkdown, $m);

    return html_entity_decode($m[1]);
}

it('does not ask anyone to verify while email sending is not set up', function () {
    app(Settings::class)->set(['require_email_verification' => true]);

    $user = signUp($this);

    expect($user->email_verified_at)->not->toBeNull();
    $this->get(route('dashboard'))->assertOk();
    Mail::assertNotSent(TemplateMail::class, fn (TemplateMail $m) => str_contains($m->bodyMarkdown, '/email/verify/'));
});

it('asks new learners to verify before they can use their account', function () {
    enforceVerification();
    $course = Course::factory()->withLessons()->create();

    $user = signUp($this);

    expect($user->email_verified_at)->toBeNull();
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $this->post(route('courses.enroll', $course))->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk()->assertSee($user->email);
    $this->get(route('settings.profile'))->assertOk();

    expect(EmailLog::where('user_id', $user->id)->pluck('template')->all())->toBe(['verify_email']);
});

it('verifies the address from the emailed link and then sends the welcome email', function () {
    enforceVerification(['site_url' => 'https://lms.example.test']);
    $user = signUp($this);
    $link = verificationLink($user);

    expect($link)->toStartWith('https://lms.example.test/email/verify/'.$user->id.'/');

    // The link is signed for the site address, so it is opened there.
    $path = parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY);
    $this->withServerVariables(['HTTPS' => 'on', 'HTTP_HOST' => 'lms.example.test'])
        ->get('https://lms.example.test'.$path)
        ->assertRedirect()->assertSessionHas('success');

    expect($user->fresh()->email_verified_at)->not->toBeNull()
        ->and(EmailLog::where('user_id', $user->id)->pluck('template')->all())->toBe(['verify_email', 'welcome']);
    $this->get(route('dashboard'))->assertOk();
});

it('rejects tampered verification links', function () {
    enforceVerification();
    $user = signUp($this);

    $this->get(verificationLink($user).'x')->assertForbidden();
    expect($user->fresh()->email_verified_at)->toBeNull();
});

it('builds the verification link on the site address, not on forged headers', function () {
    enforceVerification(['site_url' => 'https://lms.example.test']);

    $this->withHeaders(['X-Forwarded-Host' => 'evil.example'])->post(route('register'), [
        'name' => 'Kişi', 'email' => 'kisi@example.test', 'password' => 'Parola-12345', 'password_confirmation' => 'Parola-12345',
    ]);

    expect(verificationLink(User::where('email', 'kisi@example.test')->first()))
        ->toStartWith('https://lms.example.test/')->not->toContain('evil');
});

it('sends a new link on request', function () {
    enforceVerification();
    $user = signUp($this);

    $this->post(route('verification.send'))->assertRedirect()->assertSessionHas('status', 'verification-link-sent');
    expect(EmailLog::where('user_id', $user->id)->where('template', 'verify_email')->count())->toBe(2);
});

it('asks to verify again after the email address changes', function () {
    enforceVerification();
    $user = userWithRole();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $this->put(route('settings.profile.update'), ['name' => $user->name, 'username' => $user->username, 'email' => 'yeni-adres@example.test', 'locale' => 'tr'])
        ->assertRedirect(route('verification.notice'));

    expect($user->fresh()->email_verified_at)->toBeNull();
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    Mail::assertSent(TemplateMail::class, fn (TemplateMail $m) => $m->hasTo('yeni-adres@example.test'));
});

it('never locks admins out and lets them confirm addresses by hand', function () {
    enforceVerification();
    $admin = userWithRole('admin');
    $admin->forceFill(['email_verified_at' => null])->save();
    $learner = userWithRole();
    $learner->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($admin)->get(route('studio.users.index'))->assertOk();
    $this->put(route('studio.users.update', $learner), ['roles' => ['student'], 'is_active' => 1, 'email_verified' => 1])->assertRedirect();
    expect($learner->fresh()->email_verified_at)->not->toBeNull();

    $this->post(route('studio.users.store'), ['name' => 'Eğitmen', 'email' => 'egitmen@example.test', 'password' => 'Parola-12345']);
    expect(User::where('email', 'egitmen@example.test')->first()->email_verified_at)->not->toBeNull();
});

it('stops asking when verification is switched off', function () {
    enforceVerification();
    $user = signUp($this);
    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));

    app(Settings::class)->set(['require_email_verification' => false]);
    $this->get(route('dashboard'))->assertOk();
});

it('keeps the verification email editable but always on', function () {
    $this->actingAs(userWithRole('admin'));
    $this->get(route('studio.emails.index'))->assertOk()->assertSee(__('Email verification'));
    $template = EmailTemplate::where('key', 'verify_email')->first();

    $this->post(route('studio.emails.toggle', $template))->assertStatus(422);
    $this->put(route('studio.emails.update', $template), ['enabled' => 0, 'subject' => 'Doğrula {{name}}', 'body' => '[Tıkla]({{verification_url}})'])->assertRedirect();
    expect($template->fresh())->enabled->toBeTrue()->subject->toBe('Doğrula {{name}}');

    enforceVerification();
    $user = userWithRole();
    $user->forceFill(['email_verified_at' => null])->save();
    expect(app(LifecycleMailer::class)->verifyEmail($user))->toBeTrue();
    Mail::assertSent(TemplateMail::class, fn (TemplateMail $m) => str_starts_with($m->bodyMarkdown, '[Tıkla](http'));
});

it('lets admins switch verification from the settings page', function () {
    $this->actingAs(userWithRole('admin'))->put(route('studio.settings.update'), [
        'site_name' => 'LMS', 'default_locale' => 'tr', 'require_email_verification' => 0,
    ])->assertRedirect();

    expect(setting('require_email_verification'))->toBeFalse();
    $this->get(route('studio.settings.edit'))->assertOk()->assertSee(__('Require email verification'));
});
