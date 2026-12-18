<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** One dated item on a user's calendar, normalised from live classes, timetables, deadlines and appointments. */
final class CalendarEvent
{
    /**
     * @param  string  $uid  Stable id, the same on every export ("live-class-12").
     * @param  CarbonImmutable  $start  In the app timezone; midnight of the day for all-day events.
     * @param  CarbonImmutable  $end  Exclusive end; the next midnight for a one-day all-day event.
     */
    public function __construct(
        public readonly string $uid,
        public readonly string $type,
        public readonly string $title,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly bool $allDay,
        public readonly string $color,
        public readonly ?string $url = null,
        public readonly ?string $description = null,
    ) {}

    /** Whether any part of the event falls on the given day. */
    public function occursOn(CarbonImmutable $day): bool
    {
        $dayStart = $day->startOfDay();

        return $this->start->lt($dayStart->addDay()) && ($this->end->gt($dayStart) || $this->start->gte($dayStart));
    }
}
