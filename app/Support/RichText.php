<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * HTML written in the rich text editor. Everything is sanitized on save and again on display:
 * scripts, event handlers and inline styles are removed, links and images must use safe schemes,
 * and the only embeds allowed are YouTube and Vimeo players.
 */
class RichText
{
    public const EMBED_HOSTS = ['www.youtube-nocookie.com', 'www.youtube.com', 'youtube.com', 'player.vimeo.com'];

    public static function sanitize(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        static $sanitizer;
        $sanitizer ??= new HtmlSanitizer(static::config());

        $clean = trim($sanitizer->sanitize($html));
        // An embed whose address was not allowed is left without a src: drop it entirely.
        $clean = preg_replace('#<iframe(?![^>]*\ssrc=)[^>]*>\s*</iframe>#i', '', $clean);

        return in_array($clean, ['<p></p>', '<p><br /></p>'], true) ? '' : $clean;
    }

    /** Plain text, e.g. for excerpts and meta descriptions. */
    public static function text(?string $html): string
    {
        $html = preg_replace('/<(br|\/p|\/h[1-6]|\/li|\/blockquote|\/tr)\b[^>]*>/i', '$0 ', (string) $html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));
    }

    protected static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeMedias()
            ->allowAttribute('style', ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'img', 'figure', 'th', 'td'])
            ->allowAttribute('data-type', ['ul', 'li', 'div'])
            ->allowAttribute('data-checked', ['li'])
            ->allowAttribute('colspan', ['td', 'th'])
            ->allowAttribute('rowspan', ['td', 'th'])
            ->allowElement('mark')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('figure', ['class'])
            ->allowElement('figcaption')
            ->allowElement('input', ['type', 'checked', 'disabled'])
            ->allowElement('div', ['data-type', 'class', 'data-youtube-video'])
            ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen', 'title', 'loading'])
            ->forceAttribute('iframe', 'loading', 'lazy')
            ->forceAttribute('iframe', 'referrerpolicy', 'strict-origin-when-cross-origin')
            ->allowAttribute('class', ['div', 'figure', 'a', 'img'])
            ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
            {
                public function getSupportedElements(): ?array
                {
                    return null;
                }

                public function getSupportedAttributes(): ?array
                {
                    return ['style', 'src', 'class', 'type'];
                }

                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return match ($attribute) {
                        // Only alignment and image width survive from inline styles.
                        'style' => RichText::style($value),
                        'src' => $element === 'iframe' ? RichText::embedSrc($value) : $value,
                        // A small set of classes the editor uses for layout (buttons, alignment, embeds).
                        'class' => RichText::classes($value),
                        'type' => $element === 'input' ? ($value === 'checkbox' ? 'checkbox' : null) : $value,
                        default => $value,
                    };
                }
            });

        return $config;
    }

    public static function style(string $value): ?string
    {
        $kept = [];
        foreach (explode(';', $value) as $declaration) {
            [$property, $val] = array_map('trim', explode(':', $declaration, 2) + [1 => '']);
            $property = strtolower($property);
            if ($property === 'text-align' && in_array(strtolower($val), ['left', 'center', 'right', 'justify'], true)) {
                $kept[] = 'text-align: '.strtolower($val);
            } elseif (in_array($property, ['width', 'max-width'], true) && preg_match('/^\d{1,4}(px|%)$/', $val)) {
                $kept[] = $property.': '.$val;
            }
        }

        return $kept ? implode('; ', $kept) : null;
    }

    public static function embedSrc(string $value): ?string
    {
        $parts = parse_url($value);

        return ($parts['scheme'] ?? '') === 'https' && in_array($parts['host'] ?? '', self::EMBED_HOSTS, true) ? $value : null;
    }

    public static function classes(string $value): ?string
    {
        $allowed = ['btn', 'btn-secondary', 'align-left', 'align-center', 'align-right', 'align-wide', 'embed', 'callout', 'callout-info', 'callout-warning', 'callout-success'];
        $kept = array_values(array_intersect(preg_split('/\s+/', trim($value)), $allowed));

        return $kept ? implode(' ', $kept) : null;
    }
}
