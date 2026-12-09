<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Markdown
{
    /** Render user-authored markdown to safe HTML (raw HTML is stripped, unsafe links removed). */
    public static function render(?string $markdown): string
    {
        if (blank($markdown)) {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
        ]);
    }

    public static function html(?string $markdown): HtmlString
    {
        return new HtmlString(static::render($markdown));
    }

    /** Convert a YouTube / Vimeo watch URL to an embeddable URL. Returns null for anything else. */
    public static function embedUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }

    /**
     * What the video player should play for a URL: ['provider' => 'youtube'|'vimeo', 'id' => ...]
     * or ['provider' => 'html5', 'src' => ...] for a direct file. Null for anything else.
     */
    public static function videoSource(?string $url): ?array
    {
        if (blank($url)) {
            return null;
        }

        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return ['provider' => 'youtube', 'id' => $m[1]];
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return ['provider' => 'vimeo', 'id' => $m[1]];
        }

        if (static::isVideoFile($url)) {
            return ['provider' => 'html5', 'src' => $url];
        }

        return null;
    }

    /** Direct video file (mp4/webm) that can be played with <video>. */
    public static function isVideoFile(?string $url): bool
    {
        return (bool) ($url && preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $url));
    }
}
