<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** Writes iCalendar (RFC 5545) documents. */
class Ics
{
    /** @param  iterable<CalendarEvent>  $events */
    public static function calendar(string $name, iterable $events): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//LMSLite//Calendar//'.strtoupper(app()->getLocale()),
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.self::escape($name),
        ];
        $stamp = self::utc(CarbonImmutable::now());
        foreach ($events as $event) {
            array_push($lines, ...self::event($event, $stamp));
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    /** @return list<string> */
    protected static function event(CalendarEvent $event, string $stamp): array
    {
        $lines = [
            'BEGIN:VEVENT',
            'UID:'.$event->uid.'@'.self::host(),
            'DTSTAMP:'.$stamp,
        ];
        if ($event->allDay) {
            $lines[] = 'DTSTART;VALUE=DATE:'.$event->start->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$event->end->format('Ymd');
        } else {
            $lines[] = 'DTSTART:'.self::utc($event->start);
            $lines[] = 'DTEND:'.self::utc($event->end);
        }
        $lines[] = 'SUMMARY:'.self::escape($event->title);
        if ($event->url) {
            $lines[] = 'URL:'.$event->url;
        }
        $description = trim(implode("\n\n", array_filter([$event->description, $event->url])));
        if ($description !== '') {
            $lines[] = 'DESCRIPTION:'.self::escape($description);
        }
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /** Escapes a TEXT value: backslash, semicolon, comma and line breaks. */
    public static function escape(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $text);
    }

    /** Folds a content line so no physical line is longer than 75 octets, never splitting a UTF-8 character. */
    public static function fold(string $line): string
    {
        $out = '';
        $length = 0;
        foreach (mb_str_split($line) as $char) {
            $bytes = strlen($char);
            if ($length + $bytes > 75) {
                $out .= "\r\n ";
                $length = 1;
            }
            $out .= $char;
            $length += $bytes;
        }

        return $out;
    }

    protected static function utc(CarbonImmutable $time): string
    {
        return $time->utc()->format('Ymd\THis\Z');
    }

    protected static function host(): string
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'lmslite';
    }
}
