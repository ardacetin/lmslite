<?php

namespace App\Services;

use App\Events\CourseCompleted;
use App\Events\LessonCompleted;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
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

    /** With enforce_lesson_completion, a lesson is locked until all earlier lessons are complete. */
    public function isLocked(?User $user, Lesson $lesson, ?Collection $ordered = null, ?Collection $completedIds = null): bool
    {
        $course = $lesson->course;
        if (! $course->enforce_lesson_completion || ! $user || $user->isModerator() || $course->isInstructor($user)) {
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
        // Sequential courses: a lesson behind the lock cannot be completed, whichever path asks
        // (the Complete button, a quiz submission or an assignment submission).
        if (! $enrollment || $this->isLocked($user, $lesson)) {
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
        Enrollment::query()->where('user_id', $user->id)->where('course_id', $lesson->course_id)->update(['current_lesson_id' => $lesson->id]);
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
        if ($enrollment?->current_lesson_id && ! $completed->contains($enrollment->current_lesson_id)) {
            return $ordered->firstWhere('id', $enrollment->current_lesson_id) ?? $ordered->first();
        }

        return $ordered->first(fn ($l) => ! $completed->contains($l->id)) ?? $ordered->first();
    }
}
