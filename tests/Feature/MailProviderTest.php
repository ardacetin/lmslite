<?php

use App\Mail\TemplateMail;
use App\Mail\Transport\ResendTransport;
use App\Support\MailSettings;
use App\Support\Settings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

function useResend(array $extra = []): void
{
    app(Settings::class)->set(array_merge([
        'mail_enabled' => true, 'mail_driver' => 'resend', 'resend_api_key' => Crypt::encryptString('re_test_123'),
        'mail_from_address' => 'noreply@lms.example.test', 'mail_from_name' => 'LMS',
    ], $extra));
    MailSettings::refresh();
}

it('saves the Resend key encrypted and keeps it when the field is left empty', function () {
    $this->actingAs(userWithRole('admin'));
    $form = ['mail_enabled' => 1, 'mail_driver' => 'resend', 'mail_encryption' => 'tls', 'mail_from_address' => 'noreply@lms.example.test'];

    $this->put(route('studio.emails.settings'), $form)->assertSessionHasErrors('resend_api_key');
    $this->put(route('studio.emails.settings'), $form + ['resend_api_key' => 'abc'])->assertSessionHasErrors('resend_api_key');

    $this->put(route('studio.emails.settings'), $form + ['resend_api_key' => 're_live_456'])->assertSessionHasNoErrors();
    $stored = app(Settings::class)->get('resend_api_key');
    expect($stored)->not->toContain('re_live_456')->and(Crypt::decryptString($stored))->toBe('re_live_456');

    // No SMTP server is needed for Resend, and an empty key field keeps the saved key.
    $this->put(route('studio.emails.settings'), $form)->assertSessionHasNoErrors();
    expect(MailSettings::resendKey())->toBe('re_live_456');

    $this->get(route('studio.emails.index'))->assertOk()->assertSee('Resend')->assertDontSee('re_live_456');

    $this->put(route('studio.emails.settings'), $form + ['mail_enabled' => 0, 'remove_resend_key' => 1])->assertSessionHasNoErrors();
    expect(MailSettings::resendKey())->toBeNull();
});

it('still requires an SMTP server when SMTP is chosen', function () {
    $this->actingAs(userWithRole('admin'))
        ->put(route('studio.emails.settings'), ['mail_enabled' => 1, 'mail_driver' => 'smtp', 'mail_encryption' => 'tls', 'mail_from_address' => 'a@b.test'])
        ->assertSessionHasErrors('mail_host');
});

it('sends lifecycle emails through the Resend API', function () {
    Http::fake(['api.resend.com/emails' => Http::response(['id' => 'em_123'])]);
    useResend();

    expect(config('mail.default'))->toBe('resend')->and(MailSettings::isLive())->toBeTrue();

    Mail::to('ogrenci@example.test', 'Öğrenci')->send(new TemplateMail('Merhaba', '**Hoş geldin**', 'https://lms.example.test/unsub'));

    Http::assertSent(function (Request $request) {
        $body = $request->data();

        return $request->url() === 'https://api.resend.com/emails'
            && $request->hasHeader('Authorization', 'Bearer re_test_123')
            && $body['from'] === '"LMS" <noreply@lms.example.test>'
            && $body['to'] === ['"Öğrenci" <ogrenci@example.test>']
            && $body['subject'] === 'Merhaba'
            && str_contains($body['html'], '<strong>Hoş geldin</strong>')
            && filled($body['text'])
            && $body['headers']['List-Unsubscribe'] === '<https://lms.example.test/unsub>';
    });
});

it('reports Resend errors as failed sends', function () {
    Http::fake(['api.resend.com/emails' => Http::response(['name' => 'validation_error', 'message' => 'The lms.example.test domain is not verified.'], 403)]);
    useResend();

    expect(fn () => Mail::to('a@example.test')->send(new TemplateMail('Konu', 'Metin')))
        ->toThrow(TransportException::class, 'domain is not verified');
});

it('falls back to the log when Resend is chosen without a key', function () {
    useResend(['resend_api_key' => null]);

    expect(config('mail.default'))->toBe('log')->and(MailSettings::isLive())->toBeFalse();
});

it('checks the Resend key and the sender domain', function () {
    useResend();

    Http::fake(['api.resend.com/domains' => Http::sequence()
        ->push(['data' => [['name' => 'lms.example.test', 'status' => 'verified']]])
        ->push(['data' => [['name' => 'lms.example.test', 'status' => 'pending']]])
        ->push(['data' => [['name' => 'other.test', 'status' => 'verified']]])
        ->push(['name' => 'restricted_api_key', 'message' => 'restricted'], 401)
        ->push(['name' => 'validation_error', 'message' => 'API key is invalid'], 400)]);

    expect(MailSettings::verify())->toBe([true, __('Resend is ready: :domain is verified.', ['domain' => 'lms.example.test'])])
        ->and(MailSettings::verify()[0])->toBeFalse()
        ->and(MailSettings::verify()[1])->toContain('other.test')
        ->and(MailSettings::verify()[0])->toBeTrue()
        ->and(MailSettings::verify())->toBe([false, __('Resend rejected the API key: :error', ['error' => 'API key is invalid'])]);
});

it('runs the connection check from the settings form', function () {
    Http::fake(['api.resend.com/domains' => Http::response(['data' => [['name' => 'lms.example.test', 'status' => 'verified']]])]);
    $this->actingAs(userWithRole('admin'))->put(route('studio.emails.settings'), [
        'mail_enabled' => 1, 'mail_driver' => 'resend', 'mail_encryption' => 'tls', 'resend_api_key' => 're_live_456',
        'mail_from_address' => 'noreply@lms.example.test', 'verify' => 1,
    ])->assertSessionHas('success', fn ($m) => str_contains($m, 'lms.example.test'));

    Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer re_live_456'));
});

it('sends the panel test email through Resend', function () {
    Http::fake(['api.resend.com/emails' => Http::response(['id' => 'em_1'])]);
    $admin = userWithRole('admin');
    useResend();

    $this->actingAs($admin)->post(route('studio.emails.settings.test'))
        ->assertSessionHas('success', __('Test email sent to :email.', ['email' => $admin->email]));
    Http::assertSent(fn (Request $r) => $r['to'] === [$admin->email]);
});

it('reports a clear error when the SMTP server cannot be reached', function () {
    app(Settings::class)->set(['mail_enabled' => true, 'mail_driver' => 'smtp', 'mail_host' => '127.0.0.1', 'mail_port' => 1, 'mail_encryption' => 'tls', 'mail_from_address' => 'a@b.test']);

    [$ok, $message] = MailSettings::verify();
    expect($ok)->toBeFalse()->and($message)->toContain('SMTP');
});

it('only uses the resend transport class for the resend mailer', function () {
    useResend();
    expect(Mail::mailer('resend')->getSymfonyTransport())->toBeInstanceOf(ResendTransport::class);
});
