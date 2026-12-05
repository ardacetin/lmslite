<?php

namespace App\Support;

use App\Mail\Transport\ResendTransport;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;

/**
 * Applies the mail settings managed in Studio to Laravel's mail config at runtime,
 * so nothing mail-related has to live in .env.
 *
 * Two delivery providers are supported: any SMTP server, or Resend's HTTP API.
 */
class MailSettings
{
    public const DRIVERS = ['smtp', 'resend'];

    /** Ready-made SMTP settings the panel can fill in: host, port, encryption. */
    public const SMTP_PRESETS = [
        'hostinger' => ['Hostinger Email', 'smtp.hostinger.com', 465, 'ssl'],
        'google' => ['Google Workspace / Gmail', 'smtp.gmail.com', 587, 'tls'],
        'outlook' => ['Microsoft 365 / Outlook', 'smtp.office365.com', 587, 'tls'],
        'yandex' => ['Yandex 360', 'smtp.yandex.com', 465, 'ssl'],
        'zoho' => ['Zoho Mail', 'smtp.zoho.eu', 465, 'ssl'],
        'brevo' => ['Brevo', 'smtp-relay.brevo.com', 587, 'tls'],
        'mailgun' => ['Mailgun (EU)', 'smtp.eu.mailgun.org', 587, 'tls'],
        'ses' => ['Amazon SES (Frankfurt)', 'email-smtp.eu-central-1.amazonaws.com', 587, 'tls'],
        'resend' => ['Resend SMTP', 'smtp.resend.com', 465, 'ssl'],
    ];

    public static function apply(): void
    {
        $s = app(Settings::class);

        config([
            'mail.from.address' => $s->get('mail_from_address') ?: config('mail.from.address'),
            'mail.from.name' => $s->get('mail_from_name') ?: $s->get('site_name'),
        ]);

        if (! self::configured()) {
            config(['mail.default' => 'log']);

            return;
        }

        if (self::driver() === 'resend') {
            config([
                'mail.default' => 'resend',
                'mail.mailers.resend' => ['transport' => 'resend'],
            ]);

            return;
        }

        $encryption = $s->get('mail_encryption', 'tls');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
                'host' => $s->get('mail_host'),
                'port' => (int) ($s->get('mail_port') ?: ($encryption === 'ssl' ? 465 : 587)),
                'username' => $s->get('mail_username'),
                'password' => self::password(),
                'timeout' => 15,
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ],
        ]);
    }

    /** Re-applies the settings and drops mailers built from the old ones. */
    public static function refresh(): void
    {
        self::apply();
        Mail::forgetMailers();
    }

    /** The transport behind the "resend" mailer; registered in AppServiceProvider. */
    public static function resendTransport(): ResendTransport
    {
        return new ResendTransport(app(Factory::class), (string) self::resendKey());
    }

    public static function driver(): string
    {
        $driver = setting('mail_driver');

        return in_array($driver, self::DRIVERS, true) ? $driver : 'smtp';
    }

    /** Sending is on and the chosen provider has what it needs. */
    public static function configured(): bool
    {
        if (! setting('mail_enabled')) {
            return false;
        }

        return self::driver() === 'resend' ? filled(self::resendKey()) : filled(setting('mail_host'));
    }

    public static function password(): ?string
    {
        return self::secret('mail_password');
    }

    public static function resendKey(): ?string
    {
        return self::secret('resend_api_key');
    }

    public static function isLive(): bool
    {
        return in_array(config('mail.default'), self::DRIVERS, true);
    }

    /**
     * Checks the saved connection without sending anything: logs in to the SMTP server,
     * or asks Resend for the account's domains.
     *
     * @return array{0: bool, 1: string}
     */
    public static function verify(): array
    {
        self::refresh();

        if (! self::configured()) {
            return [false, __('Turn sending on and fill in the provider details first.')];
        }

        return self::driver() === 'resend' ? self::verifyResend() : self::verifySmtp();
    }

    protected static function verifySmtp(): array
    {
        try {
            $transport = Mail::mailer('smtp')->getSymfonyTransport();
            if ($transport instanceof SmtpTransport) {
                $transport->start();
                $transport->stop();
            }
        } catch (\Throwable $e) {
            return [false, __('Could not connect to the SMTP server: :error', ['error' => mb_substr($e->getMessage(), 0, 200)])];
        }

        return [true, __('Connected to :host and signed in.', ['host' => setting('mail_host')])];
    }

    protected static function verifyResend(): array
    {
        try {
            $response = Http::withToken((string) self::resendKey())->acceptJson()->timeout(15)
                ->get(ResendTransport::ENDPOINT.'/domains');
        } catch (\Throwable $e) {
            return [false, __('Could not reach Resend: :error', ['error' => mb_substr($e->getMessage(), 0, 200)])];
        }

        // A "sending access" key works for sending but may not list domains.
        if ($response->status() === 401 && $response->json('name') === 'restricted_api_key') {
            return [true, __('The Resend API key is valid (sending access only).')];
        }
        if ($response->failed()) {
            return [false, __('Resend rejected the API key: :error', ['error' => $response->json('message') ?: 'HTTP '.$response->status()])];
        }

        $domains = collect($response->json('data', []));
        $fromDomain = strtolower((string) str(setting('mail_from_address'))->after('@'));
        $match = $domains->first(fn ($d) => strtolower($d['name'] ?? '') === $fromDomain);

        if (! $match) {
            return [false, $domains->isEmpty()
                ? __('The Resend API key works, but no domain is added yet. Add and verify :domain in Resend.', ['domain' => $fromDomain])
                : __('The Resend API key works, but :domain is not one of its domains (:list).', ['domain' => $fromDomain, 'list' => $domains->pluck('name')->implode(', ')])];
        }
        if (($match['status'] ?? null) !== 'verified') {
            return [false, __(':domain is in Resend but not verified yet (status: :status). Add the DNS records Resend shows you.', ['domain' => $fromDomain, 'status' => $match['status'] ?? '?'])];
        }

        return [true, __('Resend is ready: :domain is verified.', ['domain' => $fromDomain])];
    }

    protected static function secret(string $key): ?string
    {
        $stored = app(Settings::class)->get($key);
        if (blank($stored)) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return null;
        }
    }
}
