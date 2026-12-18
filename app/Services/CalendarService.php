<?php

namespace App\Services;

use App\Enums\CertificateRequestStatus;
use App\Models\Assignment;
use App\Models\Batch;
use App\Models\BatchTimetable;
use App\Models\CertificateRequest;
use App\Models\Lesson;
use App\Models\LiveClass;
use App\Models\User;
use App\Support\CalendarEvent;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Collects the dated items one user may see: live classes and timetable entries of their
 * batches, batch start and end dates, assignment due dates and evaluation appointments.
 *
 * Learners see what belongs to the batches and courses they are enrolled in; instructors and
 * evaluators also see what they teach, host or evaluate. The calendar is personal, so
 * moderators are not shown every item on the site.
 */
class CalendarService
{
    /** Chip colour and icon of each event type. */
    public const TYPES = [
        'live_class' => ['color' => 'red', 'icon' => 'ri-vidicon-line'],
        'timetable' => ['color' => 'blue', 'icon' => 'ri-calendar-event-line'],
        'assignment' => ['color' => 'orange', 'icon' => 'ri-draft-line'],
        'evaluation' => ['color' => 'purple', 'icon' => 'ri-user-voice-line'],
        'batch' => ['color' => 'green', 'icon' => 'ri-group-line'],
    ];

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'live_class' => __('Live class'),
            'timetable' => __('Batch schedule'),
            'assignment' => __('Assignment due'),
            'evaluation' => __('Evaluation'),
            'batch' => __('Batch dates'),
            default => $type,
        };
    }

    /** @return Collection<int, CalendarEvent> sorted by start */
    public function eventsFor(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $from = CarbonImmutable::instance($from)->setTimezone(config('app.timezone'));
        $to = CarbonImmutable::instance($to)->setTimezone(config('app.timezone'));
        $batchIds = $this->batchIds($user);

        return collect()
            ->merge($this->batchDates($batchIds, $from, $to))
            ->merge($this->liveClasses($batchIds, $from, $to))
            ->merge($this->timetable($batchIds, $from, $to))
            ->merge($this->assignments($user, $batchIds, $from, $to))
            ->merge($this->evaluations($user, $from, $to))
            ->filter(fn (CalendarEvent $e) => $e->start->lte($to) && ($e->end->gt($from) || $e->start->gte($from)))
            ->sortBy(fn (CalendarEvent $e) => [$e->start->getTimestamp(), $e->allDay ? 0 : 1, $e->title])
            ->values();
    }

    /** Batches the user is enrolled in or teaches. */
    protected function batchIds(User $user): Collection
    {
        return $user->batchEnrollments()->pluck('batch_id')
            ->merge($user->instructedBatches()->pluck('batches.id'))
            ->unique()->values();
    }

    protected function batchDates(Collection $batchIds, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($batchIds->isEmpty()) {
            return collect();
        }

        return Batch::whereIn('id', $batchIds)
            ->where(fn ($q) => $q->where(fn ($d) => $this->onDays($d, 'start_date', $from, $to))
                ->orWhere(fn ($d) => $this->onDays($d, 'end_date', $from, $to)))
            ->get()
            ->flatMap(fn (Batch $batch) => [
                $this->allDay("batch-{$batch->id}-start", 'batch', __('Batch starts: :title', ['title' => $batch->title]), $batch->start_date, route('batches.show', $batch)),
                $this->allDay("batch-{$batch->id}-end", 'batch', __('Batch ends: :title', ['title' => $batch->title]), $batch->end_date, route('batches.show', $batch)),
            ]);
    }

    protected function liveClasses(Collection $batchIds, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($batchIds->isEmpty()) {
            return collect();
        }

        // A class that started the day before may still be running at the start of the range.
        return LiveClass::with('batch')->whereIn('batch_id', $batchIds)
            ->whereBetween('starts_at', [$from->subDay(), $to])
            ->get()
            ->map(fn (LiveClass $class) => $this->liveClassEvent($class));
    }

    public function liveClassEvent(LiveClass $class): CalendarEvent
    {
        return new CalendarEvent(
            uid: "live-class-{$class->id}",
            type: 'live_class',
            title: $class->title,
            start: $this->time($class->starts_at),
            end: $this->time($class->endsAt()),
            allDay: false,
            color: self::TYPES['live_class']['color'],
            url: route('batches.show', ['batch' => $class->batch, 'tab' => 'live']),
            description: implode("\n", array_filter([
                $class->batch->title,
                $class->description,
                $class->join_url ? __('Join: :url', ['url' => $class->join_url]) : null,
            ])),
        );
    }

    protected function timetable(Collection $batchIds, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($batchIds->isEmpty()) {
            return collect();
        }

        return BatchTimetable::with('batch', 'reference')->whereIn('batch_id', $batchIds)
            ->where(fn ($q) => $this->onDays($q, 'date', $from, $to))
            ->get()
            ->map(function (BatchTimetable $entry) {
                $url = route('batches.show', ['batch' => $entry->batch, 'tab' => 'schedule']);
                $title = $entry->displayTitle();
                if (! $entry->start_time) {
                    return $this->allDay("timetable-{$entry->id}", 'timetable', $title, $entry->date, $url, $entry->batch->title);
                }
                $start = $this->at($entry->date, $entry->start_time);
                $end = $entry->end_time ? $this->at($entry->date, $entry->end_time) : $start->addHour();

                return new CalendarEvent(
                    uid: "timetable-{$entry->id}",
                    type: 'timetable',
                    title: $title,
                    start: $start,
                    end: $end->gt($start) ? $end : $start,
                    allDay: false,
                    color: self::TYPES['timetable']['color'],
                    url: $url,
                    description: $entry->batch->title,
                );
            });
    }

    /**
     * Learners: assignments of their courses (directly or through a lesson) and of their batches.
     * Teaching staff: assignments they created or that belong to courses they teach.
     */
    protected function assignments(User $user, Collection $batchIds, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $enrolledCourses = $user->enrollments()->select('course_id');
        $taughtCourses = $user->instructedCourses()->select('courses.id');

        return Assignment::query()
            ->whereBetween('due_at', [$from, $to])
            ->where(fn ($q) => $q
                ->whereIn('course_id', $enrolledCourses)
                ->orWhereIn('id', Lesson::whereNotNull('assignment_id')->whereIn('course_id', $user->enrollments()->select('course_id'))->select('assignment_id'))
                ->orWhereHas('batchAssessments', fn ($b) => $b->whereIn('batch_id', $batchIds))
                ->orWhere('created_by', $user->id)
                ->orWhereIn('course_id', $taughtCourses))
            ->with('course.instructors')
            ->get()
            ->map(function (Assignment $assignment) use ($user) {
                $start = $this->time($assignment->due_at);

                return new CalendarEvent(
                    uid: "assignment-{$assignment->id}-due",
                    type: 'assignment',
                    title: __('Due: :title', ['title' => $assignment->title]),
                    start: $start,
                    end: $start,
                    allDay: false,
                    color: self::TYPES['assignment']['color'],
                    url: $assignment->isEditableBy($user) ? route('studio.assignments.edit', $assignment) : route('assignments.show', $assignment),
                    description: $assignment->course?->title,
                );
            });
    }

    /** Booked evaluation appointments, as the learner being evaluated or as the evaluator. */
    protected function evaluations(User $user, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return CertificateRequest::with('user', 'course')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('evaluator_id', $user->id))
            ->where('status', '!=', CertificateRequestStatus::Cancelled->value)
            ->where(fn ($q) => $this->onDays($q, 'date', $from->subDay(), $to))
            ->get()
            ->map(function (CertificateRequest $req) use ($user) {
                $asEvaluator = $req->evaluator_id === $user->id && $req->user_id !== $user->id;
                $start = $this->at($req->date, $req->start_time);
                $end = $this->at($req->date, $req->end_time);

                return new CalendarEvent(
                    uid: "evaluation-{$req->id}",
                    type: 'evaluation',
                    title: $asEvaluator
                        ? __('Evaluation: :name · :course', ['name' => $req->user->name, 'course' => $req->course->title])
                        : __('Evaluation: :course', ['course' => $req->course->title]),
                    start: $start,
                    end: $end->gt($start) ? $end : $start,
                    allDay: false,
                    color: self::TYPES['evaluation']['color'],
                    url: $asEvaluator ? route('studio.evaluations.show', $req) : route('courses.show', $req->course),
                    description: $req->meeting_link ? __('Meeting link: :url', ['url' => $req->meeting_link]) : null,
                );
            });
    }

    /** Date columns may hold a time part ("2027-01-12 00:00:00"), so compare dates, not strings. */
    protected function onDays(Builder $query, string $column, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $query->whereDate($column, '>=', $from->toDateString())->whereDate($column, '<=', $to->toDateString());
    }

    protected function allDay(string $uid, string $type, string $title, CarbonInterface $date, ?string $url, ?string $description = null): CalendarEvent
    {
        $day = CarbonImmutable::parse($date->toDateString(), config('app.timezone'));

        return new CalendarEvent($uid, $type, $title, $day, $day->addDay(), true, self::TYPES[$type]['color'], $url, $description);
    }

    /** A date column plus a time column, read in the app timezone. */
    protected function at(CarbonInterface $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($date->toDateString().' '.substr($time, 0, 5), config('app.timezone'));
    }

    protected function time(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone(config('app.timezone'));
    }
}
