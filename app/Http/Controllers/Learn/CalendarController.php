<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\CalendarService;
use App\Support\CalendarEvent;
use App\Support\Ics;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CalendarController extends Controller
{
    public function __construct(protected CalendarService $calendar) {}

    public function index(Request $request)
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'view' => ['nullable', 'in:month,agenda'],
        ]);

        $tz = config('app.timezone');
        $today = CarbonImmutable::today($tz);
        $month = $request->filled('month') ? CarbonImmutable::createFromFormat('!Y-m', $request->query('month'), $tz) : $today->startOfMonth();
        $gridStart = $month->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        $events = $this->calendar->eventsFor($request->user(), $gridStart, $gridEnd);

        $days = collect();
        for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addDay()) {
            $days->push(['date' => $day, 'events' => $events->filter(fn (CalendarEvent $e) => $e->occursOn($day))->values()]);
        }

        return view('learn.calendar.index', [
            'month' => $month,
            'today' => $today,
            'days' => $days,
            'agenda' => $days->filter(fn ($d) => $d['date']->isSameMonth($month) && $d['events']->isNotEmpty())->values(),
            'view' => $request->query('view'),
            'feedUrl' => route('calendar.feed', $request->user()->calendarToken()),
        ]);
    }

    public function reset(Request $request)
    {
        $request->user()->resetCalendarToken();

        return back()->with('success', __('Your calendar link has been reset. Update it in your calendar app.'));
    }

    /** The personal ICS feed. The secret token in the URL stands in for a login. */
    public function feed(string $token): Response
    {
        $user = User::where('calendar_token', $token)->where('is_active', true)->first();
        abort_unless($user, 404);

        if (in_array($user->locale, ['tr', 'en'], true)) {
            app()->setLocale($user->locale);
            Carbon::setLocale($user->locale);
        }

        $now = CarbonImmutable::now(config('app.timezone'));
        $events = $this->calendar->eventsFor($user, $now->subDays(30)->startOfDay(), $now->addDays(365)->endOfDay());

        return $this->ics(Ics::calendar(setting('site_name', config('app.name')), $events), 'calendar.ics');
    }

    /** A single live class as an .ics file, for "Add to calendar". */
    public function liveClass(Request $request, LiveClass $liveClass): Response
    {
        $this->authorize('participate', $liveClass->batch);

        return $this->ics(Ics::calendar($liveClass->batch->title, [$this->calendar->liveClassEvent($liveClass)]), "live-class-{$liveClass->id}.ics", 'attachment');
    }

    protected function ics(string $body, string $filename, string $disposition = 'inline'): Response
    {
        return response($body, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=900',
        ]);
    }
}
