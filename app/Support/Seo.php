<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Search and social metadata for the page being rendered: description, canonical URL,
 * robots directive and the Open Graph image. Every public page gets sensible defaults,
 * and a view can pass its own description or image through the layout.
 */
class Seo
{
    /** Query parameters that only page through the same listing; anything else is a filtered view. */
    protected const PAGING = ['page'];

    public static function title(?string $title): string
    {
        $site = (string) setting('site_name');

        if ($title) {
            return $title.' · '.$site;
        }

        // The home page: "Site — tagline" reads better in results than the bare name.
        $tagline = trim((string) __((string) setting('site_tagline')));

        return $tagline !== '' ? Str::limit($site.' — '.$tagline, 65, '…') : $site;
    }

    public static function description(?string $description, ?string $title = null): string
    {
        $text = self::clean($description);

        if ($text === '') {
            $tagline = self::clean(__((string) setting('site_tagline')));
            $text = $title ? trim($title.' — '.$tagline, ' —') : $tagline;
        }

        return Str::limit($text, 160, '…');
    }

    /** The page's address without filters, keeping only the page number of a paginated listing. */
    public static function canonical(): string
    {
        $url = url()->current();
        $page = (int) request()->query('page');

        return $page > 1 ? $url.'?page='.$page : $url;
    }

    /**
     * Search results and filtered listings (tags, tabs, categories) repeat content that lives
     * on the unfiltered page, so they are kept out of the index while their links are followed.
     */
    public static function noindex(bool $force = false): bool
    {
        if ($force || request()->is('studio', 'studio/*')) {
            return true;
        }

        return collect(request()->query())->keys()->diff(self::PAGING)->isNotEmpty();
    }

    public static function image(?string $image): ?string
    {
        $image = $image ?: Brand::logoUrl();

        // Social networks do not render SVG previews.
        if (! $image || Str::endsWith(Str::lower(parse_url($image, PHP_URL_PATH) ?? ''), '.svg')) {
            return null;
        }

        return url($image);
    }

    public static function ogLocale(): string
    {
        return app()->getLocale() === 'tr' ? 'tr_TR' : 'en_US';
    }

    /** JSON-LD script body, safe to print inside a <script> tag. */
    public static function jsonLd(array $data): string
    {
        return json_encode(['@context' => 'https://schema.org'] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /** The organisation behind the site, used as a publisher or provider in structured data. */
    public static function organization(): array
    {
        return array_filter([
            '@type' => 'Organization',
            'name' => setting('site_name'),
            'url' => route('home'),
            'logo' => self::image(null),
        ]);
    }

    protected static function clean(?string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
