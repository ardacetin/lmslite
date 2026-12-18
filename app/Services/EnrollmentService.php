<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BatchEnrollment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\User;
use App\Notifications\LmsNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentService
{
    public function canSelfEnroll(?User $user, Course $course): bool
    {
        return $user !== null
            && $course->published
            && ! $course->upcoming
            && ! $course->disable_self_learning
            && $this->missingPrerequisites($user, $course)->isEmpty();
    }

    /**
     * Prerequisite courses the user has not completed yet. Unpublished ones are left out, as learners
     * could not take them. Staff enrolling learners (by hand, in batches) do not go through this check.
     */
    public function missingPrerequisites(?User $user, Course $course): Collection
    {
        $prerequisites = $course->prerequisites->where('published', true);
        if ($prerequisites->isEmpty() || ! $user) {
            return $prerequisites->values();
        }

        $completed = Enrollment::query()->where('user_id', $user->id)->whereIn('course_id', $prerequisites->pluck('id'))
            ->whereNotNull('completed_at')->pluck('course_id');

        return $prerequisites->reject(fn (Course $prerequisite) => $completed->contains($prerequisite->id))->values();
    }

    public function enroll(User $user, Course $course, ?Batch $batch = null, string $memberType = 'student'): Enrollment
    {
        $enrollment = Enrollment::query()->firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['batch_id' => $batch?->id, 'member_type' => $memberType],
        );

        if ($batch && ! $enrollment->batch_id) {
            $enrollment->update(['batch_id' => $batch->id]);
        }

        if ($enrollment->wasRecentlyCreated) {
            $course->refreshCounters();
            // Re-enrolling keeps earlier lesson progress.
            app(ProgressService::class)->recalculate($enrollment);
        }

        return $enrollment;
    }

    public function unenroll(User $user, Course $course): void
    {
        Enrollment::query()->where('user_id', $user->id)->where('course_id', $course->id)->delete();
        $course->refreshCounters();
    }

    /**
     * Add a learner to a batch; this enrolls them into every course of the batch.
     *
     * @param  bool  $force  staff override: skip seat / deadline / self-enrolment checks
     */
    public function enrollInBatch(User $user, Batch $batch, bool $force = false): BatchEnrollment
    {
        return DB::transaction(function () use ($user, $batch, $force) {
            $existing = BatchEnrollment::query()->where('batch_id', $batch->id)->where('user_id', $user->id)->first();
            if ($existing) {
                return $existing;
            }

            if (! $force) {
                if (! $batch->published || ! $batch->allow_self_enrollment) {
                    throw ValidationException::withMessages(['batch' => __('This batch is not open for enrollment.')]);
                }
                $deadline = $batch->last_enrollment_date ?? $batch->start_date;
                if (now()->startOfDay()->gt($deadline)) {
                    throw ValidationException::withMessages(['batch' => __('The enrollment deadline for this batch has passed.')]);
                }
            }

            // Lock the batch row so two requests cannot both take the last seat.
            Batch::query()->whereKey($batch->id)->lockForUpdate()->first();
            $seatsLeft = $batch->seatsLeft();
            if ($seatsLeft !== null && $seatsLeft <= 0) {
                throw ValidationException::withMessages(['batch' => __('There are no seats left in this batch.')]);
            }

            $membership = BatchEnrollment::query()->create(['batch_id' => $batch->id, 'user_id' => $user->id]);

            foreach ($batch->courses as $course) {
                $this->enroll($user, $course, $batch);
            }

            $user->notify(new LmsNotification(
                'You have been enrolled in :batch',
                ['batch' => $batch->title],
                route('batches.show', $batch),
                'ri-group-line',
            ));

            return $membership;
        });
    }

    public function removeFromBatch(User $user, Batch $batch): void
    {
        BatchEnrollment::query()->where('batch_id', $batch->id)->where('user_id', $user->id)->delete();
        // Keep course enrollments (and progress) but detach them from the batch.
        Enrollment::query()->where('user_id', $user->id)->where('batch_id', $batch->id)->update(['batch_id' => null]);
    }

    /** When a course is added to a batch, enroll every existing batch learner into it. */
    public function syncBatchCourse(Batch $batch, Course $course): void
    {
        foreach ($batch->students as $student) {
            $this->enroll($student, $course, $batch);
        }
    }

    public function joinProgram(User $user, Program $program): void
    {
        $program->members()->syncWithoutDetaching([$user->id]);
        foreach ($program->courses as $course) {
            if ($this->canSelfEnroll($user, $course)) {
                $this->enroll($user, $course);
            }
        }
    }
}
