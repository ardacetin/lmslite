<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

/**
 * Applies the mail settings managed in Studio to Laravel's mail config at runtime,
 * so nothing mail-related has to live in .env.
 */
class MailSettings
{
    public static function apply(): void
    {
        $s = app(Settings::class);

        config([
            'mail.from.address' => $s->get('mail_from_address') ?: config('mail.from.address'),
            'mail.from.name' => $s->get('mail_from_name') ?: $s->get('site_name'),
        ]);

        if (! $s->get('mail_enabled') || ! $s->get('mail_host')) {
            config(['mail.default' => 'log']);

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

    public static function password(): ?string
    {
        $stored = app(Settings::class)->get('mail_password');
        if (blank($stored)) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function isLive(): bool
    {
        return config('mail.default') === 'smtp';
    }
}
