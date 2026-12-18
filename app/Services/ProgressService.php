<?php

namespace App\Services;

use App\Events\CourseCompleted;
use App\Events\LessonCompleted;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ProgressService
{
    /** Can the user open this lesson at all (ignoring sequential locking)? */
    public function canView(?User $user, Lesson $lesson): bool
    {
        $course = $lesson->course;

        if ($user && ($user->isModerator() || $course->isInstructor($user))) {
            return true;
        }

        if ($lesson->include_in_preview && $course->published) {
            return $user !== null || setting('allow_guest_access');
        }

        return $user !== null && $course->published && $user->isEnrolledIn($course);
    }

    /**
     * Is the lesson closed to this user for now? Two rules lock a lesson: its drip release (see
     * availableAt) and, with enforce_lesson_completion, the earlier lessons that are not complete yet.
     * Every learner path (lesson page, attachment, package, completion) goes through this check.
     */
    public function isLocked(?User $user, Lesson $lesson, ?Collection $ordered = null, ?Collection $completedIds = null, Enrollment|false|null $enrollment = null): bool
    {
        $course = $lesson->course;
        if ($this->isCourseTeam($user, $course)) {
            return false;
        }
        if ($this->availableAt($user, $lesson, $enrollment)) {
            return true;
        }
        if (! $course->enforce_lesson_completion || ! $user) {
            return false;
        }

        $ordered ??= $course->orderedLessons();
        $completedIds ??= $this->completedLessonIds($user, $course);

        foreach ($ordered as $item) {
            if ($item->id === $lesson->id) {
                return false;
            }
            if (! $completedIds->contains($item->id)) {
                return true;
            }
        }

        return false;
    }

    /**
     * When the lesson opens for this user under its drip rule; null when it is open now. The lesson's own
     * rule wins over its chapter's. A relative rule counts from the day the learner enrolled (from today
     * when they have not enrolled). The course team and moderators are never held back. Free preview
     * lessons are open to everyone without enrolling, so drip never holds them back either.
     *
     * @param  Enrollment|false|null  $enrollment  the user's enrollment when known; false when known to be none
     */
    public function availableAt(?User $user, Lesson $lesson, Enrollment|false|null $enrollment = null): ?Carbon
    {
        $rule = $lesson->releaseRule();
        if (! $rule || $lesson->include_in_preview || $this->isCourseTeam($user, $lesson->course)) {
            return null;
        }

        if (isset($rule['at'])) {
            $at = $rule['at'];
        } else {
            $enrollment ??= ($user?->enrollmentFor($lesson->course) ?? false);
            $at = ($enrollment ? $enrollment->created_at : now())->copy()->startOfDay()->addDays($rule['days']);
        }

        return $at->isFuture() ? $at : null;
    }

    /** Is at least one of these lessons released for the user? (A quiz or assignment can sit in several.) */
    public function anyReleased(User $user, Collection $lessons): bool
    {
        return $lessons->contains(fn (Lesson $lesson) => $this->availableAt($user, $lesson) === null);
    }

    protected function isCourseTeam(?User $user, Course $course): bool
    {
        return $user !== null && ($user->isModerator() || $course->isInstructor($user));
    }

    public function completedLessonIds(?User $user, Course $course): Collection
    {
        if (! $user) {
            return collect();
        }

        return LessonProgress::query()->where('user_id', $user->id)->where('course_id', $course->id)->pluck('lesson_id');
    }

    public function markComplete(User $user, Lesson $lesson): ?Enrollment
    {
        $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $lesson->course_id)->first();
        // A locked lesson (not released yet, or behind the sequence) cannot be completed, whichever path
        // asks (the Complete button, a quiz or assignment submission, or a SCORM / H5P package).
        if (! $enrollment || $this->isLocked($user, $lesson, enrollment: $enrollment)) {
            return null;
        }

        $progress = LessonProgress::query()->firstOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            ['course_id' => $lesson->course_id, 'status' => 'complete', 'completed_at' => now()],
        );

        if ($progress->wasRecentlyCreated) {
            LessonCompleted::dispatch($user, $lesson);
        }

        return $this->recalculate($enrollment);
    }

    public function markIncomplete(User $user, Lesson $lesson): void
    {
        LessonProgress::query()->where('user_id', $user->id)->where('lesson_id', $lesson->id)->delete();
        $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $lesson->course_id)->first();
        if ($enrollment) {
            $this->recalculate($enrollment);
        }
    }

    public function recalculate(Enrollment $enrollment): Enrollment
    {
        $total = Lesson::query()->where('course_id', $enrollment->course_id)->count();
        $done = LessonProgress::query()
            ->where('user_id', $enrollment->user_id)
            ->where('course_id', $enrollment->course_id)
            ->whereIn('lesson_id', Lesson::query()->where('course_id', $enrollment->course_id)->select('id'))
            ->count();

        $percent = $total > 0 ? round($done / $total * 100, 2) : 0;

        if ($percent >= 100) {
            // Atomic: of two concurrent completions only one sees the row change and fires the event.
            $now = now();
            $won = Enrollment::query()->whereKey($enrollment->id)->whereNull('completed_at')
                ->update(['progress' => $percent, 'completed_at' => $now, 'updated_at' => $now]) === 1;
            $enrollment->refresh();
            if ($won) {
                CourseCompleted::dispatch($enrollment);
            }

            return $enrollment;
        }

        $enrollment->progress = $percent;
        $enrollment->completed_at = null;
        $enrollment->save();

        return $enrollment;
    }

    /**
     * Refresh the progress of learners who have not finished the course yet, after lessons were
     * added or removed. Finished enrollments keep their completion (and certificate).
     */
    public function recalculateCourse(Course $course): void
    {
        Enrollment::query()->where('course_id', $course->id)->whereNull('completed_at')
            ->chunkById(200, fn ($enrollments) => $enrollments->each(fn (Enrollment $e) => $this->recalculate($e)));
    }

    public function setCurrentLesson(User $user, Lesson $lesson): void
    {
        $enrollment = Enrollment::query()->where('user_id', $user->id)->where('course_id', $lesson->course_id);
        (clone $enrollment)->update(['current_lesson_id' => $lesson->id]);

        // Opening a lesson counts as activity; written at most once an hour per enrollment.
        $enrollment->where(fn ($q) => $q->whereNull('last_activity_at')->orWhere('last_activity_at', '<', now()->subHour()))
            ->toBase()->update(['last_activity_at' => now()]);
    }

    /** The lesson a learner should continue from. */
    public function resumeLesson(?User $user, Course $course): ?Lesson
    {
        $ordered = $course->orderedLessons();
        if (! $user) {
            return $ordered->first();
        }

        $completed = $this->completedLessonIds($user, $course);
        $enrollment = $user->enrollmentFor($course);
        // Lessons not released yet are skipped while an open one is left to continue with.
        $ordered->load('chapter')->each->setRelation('course', $course);
        $open = $ordered->reject(fn ($l) => $this->availableAt($user, $l, $enrollment ?? false))->values();
        if ($enrollment?->current_lesson_id && ! $completed->contains($enrollment->current_lesson_id) && $open->contains('id', $enrollment->current_lesson_id)) {
            return $open->firstWhere('id', $enrollment->current_lesson_id);
        }

        return $open->first(fn ($l) => ! $completed->contains($l->id)) ?? $open->first() ?? $ordered->first();
    }
}
