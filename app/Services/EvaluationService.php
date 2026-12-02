<?php

namespace App\Services;

use App\Enums\CertificateRequestStatus;
use App\Enums\EvaluationStatus;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateEvaluation;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Models\User;
use App\Notifications\LmsNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class EvaluationService
{
    public function __construct(protected CertificateService $certificates) {}

    public function evaluatorFor(Course $course): ?User
    {
        return $course->evaluator;
    }

    public function canRequest(User $user, Course $course): bool
    {
        if (! $course->evaluation_required || ! $course->evaluator_id) {
            return false;
        }

        $enrollment = $user->enrollmentFor($course);
        if (! $enrollment || ! $enrollment->isCompleted()) {
            return false;
        }

        $hasCertificate = Certificate::query()->where('user_id', $user->id)->where('course_id', $course->id)->exists();
        $hasUpcoming = CertificateRequest::query()->where('user_id', $user->id)->where('course_id', $course->id)
            ->where('status', CertificateRequestStatus::Upcoming)->exists();

        return ! $hasCertificate && ! $hasUpcoming;
    }

    /**
     * Free slots of an evaluator for the next $days days. Each weekly schedule row is one slot.
     *
     * @return Collection<int, array{date: string, start_time: string, end_time: string}>
     */
    public function availableSlots(User $evaluator, int $days = 21): Collection
    {
        $schedules = $evaluator->evaluatorSchedules()->orderBy('day')->orderBy('start_time')->get();
        $off = $evaluator->evaluatorUnavailabilities()->get();
        $booked = CertificateRequest::query()
            ->where('evaluator_id', $evaluator->id)
            ->where('status', CertificateRequestStatus::Upcoming)
            ->get()
            ->map(fn ($r) => $r->date->toDateString().' '.substr($r->start_time, 0, 5));

        $slots = collect();
        $start = CarbonImmutable::tomorrow();
        for ($i = 0; $i < $days; $i++) {
            $date = $start->addDays($i);
            if ($off->contains(fn ($o) => $date->betweenIncluded($o->from, $o->to))) {
                continue;
            }
            foreach ($schedules->where('day', $date->isoWeekday()) as $schedule) {
                $key = $date->toDateString().' '.substr($schedule->start_time, 0, 5);
                if ($booked->contains($key)) {
                    continue;
                }
                $slots->push([
                    'date' => $date->toDateString(),
                    'start_time' => substr($schedule->start_time, 0, 5),
                    'end_time' => substr($schedule->end_time, 0, 5),
                ]);
            }
        }

        return $slots;
    }

    public function book(User $user, Course $course, string $date, string $startTime, ?Batch $batch = null): CertificateRequest
    {
        if (! $this->canRequest($user, $course) || $course->evaluator_id === $user->id) {
            throw ValidationException::withMessages(['slot' => __('You cannot request an evaluation for this course right now.')]);
        }

        $evaluator = $course->evaluator;
        $slot = $this->availableSlots($evaluator)->first(fn ($s) => $s['date'] === $date && $s['start_time'] === substr($startTime, 0, 5));
        if (! $slot) {
            throw ValidationException::withMessages(['slot' => __('The selected slot is no longer available.')]);
        }

        $request = CertificateRequest::query()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'batch_id' => $batch?->id,
            'evaluator_id' => $evaluator->id,
            'date' => $slot['date'],
            'start_time' => $slot['start_time'],
            'end_time' => $slot['end_time'],
            'status' => CertificateRequestStatus::Upcoming,
        ]);

        $evaluator->notify(new LmsNotification(
            ':name booked an evaluation for :course',
            ['name' => $user->name, 'course' => $course->title],
            route('studio.evaluations.show', $request),
            'ri-calendar-check-line',
        ));

        return $request;
    }

    public function cancel(CertificateRequest $request): void
    {
        $request->update(['status' => CertificateRequestStatus::Cancelled]);
    }

    public function evaluate(CertificateRequest $request, EvaluationStatus $status, ?int $rating, ?string $summary, User $evaluator): CertificateEvaluation
    {
        $evaluation = CertificateEvaluation::query()->updateOrCreate(
            ['certificate_request_id' => $request->id],
            [
                'user_id' => $request->user_id,
                'course_id' => $request->course_id,
                'batch_id' => $request->batch_id,
                'evaluator_id' => $evaluator->id,
                'date' => $request->date,
                'rating' => $rating,
                'status' => $status,
                'summary' => $summary,
            ],
        );

        if (in_array($status, [EvaluationStatus::Pass, EvaluationStatus::Fail], true)) {
            $request->update(['status' => CertificateRequestStatus::Completed]);
        }

        if ($status === EvaluationStatus::Pass) {
            $this->certificates->issue($request->user, $request->course, null, $evaluator, $evaluator);
        } elseif ($status === EvaluationStatus::Fail) {
            $request->user->notify(new LmsNotification(
                'Your evaluation for :course has been completed',
                ['course' => $request->course->title],
                route('courses.show', $request->course),
                'ri-file-list-3-line',
            ));
        }

        return $evaluation;
    }
}
