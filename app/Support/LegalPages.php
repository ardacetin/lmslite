<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Privacy policy and terms of use. Content is markdown stored in settings; a page with no content is hidden.
 */
class LegalPages
{
    public const PAGES = [
        'privacy' => ['setting' => 'privacy_policy', 'title' => 'Privacy Policy', 'icon' => 'ri-shield-user-line',
            'description' => 'What personal data you collect, why, how long you keep it and how people can exercise their rights.'],
        'terms' => ['setting' => 'terms_of_service', 'title' => 'Terms of Use', 'icon' => 'ri-file-list-3-line',
            'description' => 'The rules for using the site: accounts, course content, certificates and acceptable use.'],
    ];

    public static function keys(): array
    {
        return array_keys(self::PAGES);
    }

    public static function title(string $page): string
    {
        return __(self::PAGES[$page]['title']);
    }

    public static function content(string $page): ?string
    {
        $value = setting(self::PAGES[$page]['setting']);

        return filled($value) ? $value : null;
    }

    public static function published(string $page): bool
    {
        return self::content($page) !== null;
    }

    public static function updatedAt(string $page): ?Carbon
    {
        $value = setting(self::PAGES[$page]['setting'].'_updated_at');

        return $value ? Carbon::parse($value) : null;
    }

    /** Store new content; the "last updated" date only moves when the text actually changes. */
    public static function save(string $page, ?string $content): void
    {
        $key = self::PAGES[$page]['setting'];
        $content = filled($content) ? str_replace("\r\n", "\n", trim($content)) : null;

        $values = [$key => $content];
        if ($content !== self::content($page)) {
            $values[$key.'_updated_at'] = $content ? now()->toIso8601String() : null;
        }
        app(Settings::class)->set($values);
    }

    /** Published pages as [page => ['url' => ..., 'title' => ...]] for footers and forms. */
    public static function links(): array
    {
        $links = [];
        foreach (self::keys() as $page) {
            if (self::published($page)) {
                $links[$page] = ['url' => route('legal.show', $page), 'title' => self::title($page)];
            }
        }

        return $links;
    }

    /** A starter text in the current language. Site details stay as {placeholders} and are filled in on display. */
    public static function template(string $page): string
    {
        $locale = app()->getLocale() === 'tr' ? 'tr' : 'en';

        return file_get_contents(resource_path("legal/{$page}.{$locale}.md"));
    }

    /** Placeholders that can be used in the text; they always show the current settings. */
    public static function placeholders(): array
    {
        return [
            '{site_name}' => setting('site_name'),
            '{site_url}' => setting('site_url') ?: url('/'),
            '{contact_email}' => setting('contact_email') ?: __('[contact email address]'),
        ];
    }

    /** The page text with placeholders replaced by the current site details. */
    public static function rendered(string $page): ?string
    {
        $content = self::content($page);

        return $content === null ? null : strtr($content, self::placeholders());
    }
}
