<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Site branding from the panel: the main colour and the logo.
 *
 * The main colour is turned into the 50–950 "accent" ramp that BoardUI uses for buttons,
 * links, focus rings and highlights. The chosen colour becomes the 600 stop; the other
 * stops follow Tailwind's blue ramp in OKLCH, so any hue gets the same light/dark rhythm.
 */
class Brand
{
    /** BoardUI's default (Tailwind blue-600). */
    public const DEFAULT = '#2563eb';

    /** Ready-made colours offered in the panel (Tailwind *-600). */
    public const PRESETS = [
        '#2563eb' => 'Mavi',
        '#4f46e5' => 'Çivit',
        '#7c3aed' => 'Mor',
        '#c026d3' => 'Fuşya',
        '#db2777' => 'Pembe',
        '#e11d48' => 'Gül',
        '#dc2626' => 'Kırmızı',
        '#ea580c' => 'Turuncu',
        '#d97706' => 'Kehribar',
        '#16a34a' => 'Yeşil',
        '#059669' => 'Zümrüt',
        '#0d9488' => 'Camgöbeği',
        '#0891b2' => 'Turkuaz',
        '#0284c7' => 'Gök mavisi',
        '#475569' => 'Arduvaz',
        '#171717' => 'Siyah',
    ];

    /** Tailwind blue in OKLCH: [lightness, chroma relative to the 600 stop, how much a lighter/darker brand colour shifts this stop]. */
    protected const RAMP = [
        50 => [0.970, 0.06, 0.0],
        100 => [0.932, 0.13, 0.1],
        200 => [0.882, 0.24, 0.25],
        300 => [0.809, 0.43, 0.45],
        400 => [0.707, 0.67, 0.7],
        500 => [0.623, 0.87, 0.85],
        600 => [0.546, 1.0, 1.0],
        700 => [0.488, 0.99, 0.9],
        800 => [0.424, 0.81, 0.75],
        900 => [0.379, 0.60, 0.6],
        950 => [0.282, 0.37, 0.4],
    ];

    /** White text has to stay readable on the 500–600 stops, so very light colours are darkened. */
    protected const MAX_LIGHTNESS = 0.67;

    protected const MIN_LIGHTNESS = 0.2;

    public static function color(): string
    {
        $color = strtolower((string) setting('brand_color'));

        return self::isHex($color) ? $color : self::DEFAULT;
    }

    public static function isCustom(): bool
    {
        return self::color() !== self::DEFAULT;
    }

    public static function isHex(?string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-f]{6}$/i', (string) $value);
    }

    /** @return array<int, string> stop => #rrggbb */
    public static function palette(?string $hex = null): array
    {
        static $cache = [];
        $hex = strtolower($hex ?? self::color());

        return $cache[$hex] ??= self::buildPalette($hex);
    }

    /** The main colour as it is actually used (the 600 stop). */
    public static function primary(): string
    {
        return self::palette()[600];
    }

    /** CSS custom properties that re-tint the accent ramp; empty for the default colour. */
    public static function css(): string
    {
        if (! self::isCustom()) {
            return '';
        }

        $vars = collect(self::palette())->map(fn ($hex, $stop) => "--color-accent-{$stop}:{$hex}")->implode(';');

        return ":root{{$vars}}";
    }

    public static function logoUrl(): ?string
    {
        $logo = setting('logo');

        return $logo ? url(Storage::disk('public')->url($logo)) : null;
    }

    /** Local path for PDF rendering (dompdf reads files, not URLs). */
    public static function logoPath(): ?string
    {
        $logo = setting('logo');
        if (! $logo || ! Storage::disk('public')->exists($logo)) {
            return null;
        }

        return Storage::disk('public')->path($logo);
    }

    public static function faviconUrl(): ?string
    {
        $icon = setting('favicon') ?: setting('logo');

        return $icon ? Storage::disk('public')->url($icon) : null;
    }

    protected static function buildPalette(string $hex): array
    {
        [$l, $c, $h] = self::hexToOklch($hex);
        $anchor = min(max($l, self::MIN_LIGHTNESS), self::MAX_LIGHTNESS);
        $shift = $anchor - self::RAMP[600][0];

        $palette = [];
        $previous = 1.0;
        foreach (self::RAMP as $stop => [$targetL, $relC, $weight]) {
            $stopL = $stop === 600 ? $anchor : $targetL + $shift * $weight;
            // Keep the ramp strictly darker from 50 to 950.
            $stopL = min($stopL, $previous - 0.02);
            $previous = $stopL;
            $palette[$stop] = self::oklchToHex($stopL, $c * $relC, $h);
        }

        return $palette;
    }

    /** @return array{0: float, 1: float, 2: float} */
    public static function hexToOklch(string $hex): array
    {
        $hex = ltrim($hex, '#');
        [$r, $g, $b] = array_map(fn ($i) => self::toLinear(hexdec(substr($hex, $i, 2)) / 255), [0, 2, 4]);

        $l = 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b;
        $m = 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b;
        $s = 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b;
        [$l, $m, $s] = [self::cbrt($l), self::cbrt($m), self::cbrt($s)];

        $L = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
        $A = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
        $B = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;

        $C = sqrt($A * $A + $B * $B);
        $H = $C < 1e-6 ? 0.0 : fmod(rad2deg(atan2($B, $A)) + 360, 360);

        return [$L, $C, $H];
    }

    /** Converts to sRGB, lowering chroma until the colour fits (keeps hue and lightness). */
    public static function oklchToHex(float $L, float $C, float $H): string
    {
        $L = min(max($L, 0.0), 1.0);
        $rgb = self::oklchToLinear($L, $C, $H);
        if (! self::inGamut($rgb)) {
            [$lo, $hi] = [0.0, $C];
            for ($i = 0; $i < 24; $i++) {
                $mid = ($lo + $hi) / 2;
                self::inGamut(self::oklchToLinear($L, $mid, $H)) ? $lo = $mid : $hi = $mid;
            }
            $rgb = self::oklchToLinear($L, $lo, $H);
        }

        return '#'.implode('', array_map(
            fn ($v) => str_pad(dechex((int) round(min(max(self::fromLinear($v), 0), 1) * 255)), 2, '0', STR_PAD_LEFT),
            $rgb,
        ));
    }

    protected static function oklchToLinear(float $L, float $C, float $H): array
    {
        $A = $C * cos(deg2rad($H));
        $B = $C * sin(deg2rad($H));

        $l = ($L + 0.3963377774 * $A + 0.2158037573 * $B) ** 3;
        $m = ($L - 0.1055613458 * $A - 0.0638541728 * $B) ** 3;
        $s = ($L - 0.0894841775 * $A - 1.2914855480 * $B) ** 3;

        return [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];
    }

    protected static function inGamut(array $rgb): bool
    {
        foreach ($rgb as $v) {
            if ($v < -0.0001 || $v > 1.0001) {
                return false;
            }
        }

        return true;
    }

    protected static function toLinear(float $v): float
    {
        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }

    protected static function fromLinear(float $v): float
    {
        return $v <= 0.0031308 ? 12.92 * $v : 1.055 * ($v ** (1 / 2.4)) - 0.055;
    }

    protected static function cbrt(float $v): float
    {
        return $v < 0 ? -((-$v) ** (1 / 3)) : $v ** (1 / 3);
    }
}
