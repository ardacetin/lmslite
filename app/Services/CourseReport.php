<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Enums\QuizSubmissionStatus;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\ContentPackage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\PackageAttempt;
use App\Models\QuizSubmission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything the course report (PDF / Excel) and the student export need, computed in a few queries.
 */
class CourseReport
{
    public function __construct(public readonly Course $course) {}

    public function summary(): array
    {
        $enrollments = $this->course->enrollments();
        $total = (clone $enrollments)->count();
        $completed = (clone $enrollments)->whereNotNull('completed_at')->count();
        $quizzes = QuizSubmission::query()->whereIn('quiz_id', $this->course->quizzes()->select('id'));
        $assignmentIds = $this->course->assignments()->pluck('id');
        $graded = AssignmentSubmission::whereIn('assignment_id', $assignmentIds)->whereIn('status', [AssignmentStatus::Pass, AssignmentStatus::Fail]);

        return [
            'students' => $total,
            'completed' => $completed,
            'completion_rate' => $total ? round($completed / $total * 100, 1) : 0,
            'average_progress' => round((float) (clone $enrollments)->avg('progress'), 1),
            'chapters' => $this->course->chapters()->count(),
            'lessons' => $this->course->lessons()->count(),
            'rating' => round((float) $this->course->reviews()->avg('rating'), 2),
            'reviews' => $this->course->reviews()->count(),
            'certificates' => Certificate::where('course_id', $this->course->id)->count(),
            'quiz_attempts' => (clone $quizzes)->count(),
            'quiz_average' => round((float) (clone $quizzes)->avg('percentage'), 1),
            'assignment_submissions' => AssignmentSubmission::whereIn('assignment_id', $assignmentIds)->count(),
            'assignment_pass_rate' => ($g = (clone $graded)->count()) ? round((clone $graded)->where('status', AssignmentStatus::Pass)->count() / $g * 100, 1) : 0,
            'generated_at' => now(),
        ];
    }

    /** One row per enrolled learner. */
    public function students(): Collection
    {
        $lessonCount = $this->course->lessons()->count();
        $done = LessonProgress::query()->where('course_id', $this->course->id)
            ->selectRaw('user_id, count(*) as done')->groupBy('user_id')->get()->keyBy('user_id');
        $lastActivity = $this->lastActivity();
        $certified = Certificate::where('course_id', $this->course->id)->pluck('user_id')->flip();
        $bestQuiz = QuizSubmission::query()->whereIn('quiz_id', $this->course->quizzes()->select('id'))
            ->selectRaw('user_id, avg(percentage) as avg_score')->groupBy('user_id')->pluck('avg_score', 'user_id');

        return $this->course->enrollments()->with('user', 'batch', 'currentLesson')->orderBy('created_at')->get()
            ->map(fn ($e) => [
                'name' => $e->user->name,
                'email' => $e->user->email,
                'username' => $e->user->username,
                'batch' => $e->batch?->title,
                'enrolled_at' => $e->created_at,
                'progress' => (float) $e->progress,
                'lessons_done' => (int) ($done[$e->user_id]->done ?? 0),
                'lessons_total' => $lessonCount,
                'current_lesson' => $e->currentLesson?->title,
                'quiz_average' => isset($bestQuiz[$e->user_id]) ? round((float) $bestQuiz[$e->user_id], 1) : null,
                'completed_at' => $e->completed_at,
                'certificate' => isset($certified[$e->user_id]),
                'last_activity' => $lastActivity[$e->user_id] ?? null,
            ]);
    }

    /** Completion per lesson in curriculum order. */
    public function lessons(): Collection
    {
        $students = max(1, $this->course->enrollments()->count());
        $counts = LessonProgress::query()->where('course_id', $this->course->id)
            ->selectRaw('lesson_id, count(*) as c')->groupBy('lesson_id')->pluck('c', 'lesson_id');

        return $this->course->orderedLessons()->load('chapter')->map(fn ($l) => [
            'chapter' => $l->chapter->title,
            'lesson' => $l->title,
            'completed' => (int) ($counts[$l->id] ?? 0),
            'rate' => round(($counts[$l->id] ?? 0) / $students * 100, 1),
        ]);
    }

    public function quizzes(): Collection
    {
        return $this->course->quizzes()->withCount('questions')->get()->map(function ($quiz) {
            $subs = $quiz->submissions();

            return [
                'quiz' => $quiz->title,
                'questions' => $quiz->questions_count,
                'attempts' => (clone $subs)->count(),
                'learners' => (clone $subs)->distinct()->count('user_id'),
                'average' => round((float) (clone $subs)->avg('percentage'), 1),
                'pass_rate' => ($n = (clone $subs)->count()) ? round((clone $subs)->where('passed', true)->count() / $n * 100, 1) : 0,
            ];
        });
    }

    /**
     * Latest activity of each learner in this course (user_id => time): the latest of opening a
     * lesson, completing one, submitting a quiz or an assignment, and using a SCORM / H5P package.
     * Logins are not tracked, so they do not count.
     *
     * @return Collection<int, Carbon>
     */
    public function lastActivity(): Collection
    {
        $courseId = $this->course->id;
        $lessonIds = $this->course->lessons()->select('id');
        $sources = [
            Enrollment::query()->where('course_id', $courseId)->whereNotNull('last_activity_at')->pluck('last_activity_at', 'user_id'),
            LessonProgress::query()->where('course_id', $courseId)->groupBy('user_id')->selectRaw('user_id, max(completed_at) as at')->pluck('at', 'user_id'),
            QuizSubmission::query()->whereIn('quiz_id', $this->course->quizzes()->select('id'))->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id'),
            AssignmentSubmission::query()
                ->where(fn ($q) => $q->whereIn('assignment_id', $this->course->assignments()->select('id'))->orWhereIn('lesson_id', $lessonIds))
                ->groupBy('user_id')->selectRaw('user_id, max(created_at) as at')->pluck('at', 'user_id'),
            PackageAttempt::query()->whereIn('content_package_id', ContentPackage::query()->whereIn('lesson_id', $lessonIds)->select('id'))
                ->groupBy('user_id')->selectRaw('user_id, max(updated_at) as at')->pluck('at', 'user_id'),
        ];

        $latest = collect();
        foreach ($sources as $source) {
            foreach ($source as $userId => $at) {
                $at = $at ? Carbon::parse($at) : null;
                if ($at && (! isset($latest[$userId]) || $at->gt($latest[$userId]))) {
                    $latest[$userId] = $at;
                }
            }
        }

        return $latest;
    }

    /**
     * Enrolled learners who have not completed the course and have done nothing for $days days
     * (counted from enrolment when they never did anything), least recently active first.
     */
    public function inactive(int $days): Collection
    {
        $cutoff = now()->subDays($days);
        $lastActivity = $this->lastActivity();

        return $this->course->enrollments()->whereNull('completed_at')->with('user', 'currentLesson')->get()
            ->map(fn (Enrollment $e) => [
                'enrollment' => $e,
                'last_activity' => $lastActivity[$e->user_id] ?? null,
                'idle_since' => $lastActivity[$e->user_id] ?? $e->created_at,
            ])
            ->filter(fn ($row) => $row['idle_since']->lt($cutoff))
            ->sortBy(fn ($row) => $row['idle_since']->getTimestamp())
            ->values();
    }

    /**
     * Learners reaching and completing each lesson in curriculum order. A learner reached a lesson
     * when they opened it, completed it, completed the lesson before it, or got further.
     * drop_off is the share of learners who reached the previous step (enrolment for the first
     * lesson) but not this lesson. The three biggest drop-offs are flagged.
     */
    public function dropOff(): array
    {
        $lessons = $this->course->orderedLessons();
        $position = $lessons->pluck('id')->flip();
        $enrollments = $this->course->enrollments()->get(['user_id', 'current_lesson_id']);
        $completed = LessonProgress::query()->where('course_id', $this->course->id)
            ->whereIn('user_id', $this->course->enrollments()->select('user_id'))->get(['user_id', 'lesson_id'])->groupBy('user_id');

        // Furthest lesson position each learner reached (-1: not even the first lesson).
        $furthest = $enrollments->map(function ($e) use ($position, $completed) {
            $reached = $position[$e->current_lesson_id] ?? -1;
            foreach ($completed[$e->user_id] ?? [] as $p) {
                if (isset($position[$p->lesson_id])) {
                    $reached = max($reached, min($position[$p->lesson_id] + 1, $position->count() - 1));
                }
            }

            return $reached;
        });
        $completions = $completed->flatten(1)->countBy('lesson_id');

        $previous = $enrollments->count();
        $rows = $lessons->load('chapter')->values()->map(function ($lesson, $i) use ($furthest, $completions, &$previous) {
            $reached = $furthest->filter(fn ($f) => $f >= $i)->count();
            $row = [
                'lesson' => $lesson,
                'reached' => $reached,
                'completed' => (int) ($completions[$lesson->id] ?? 0),
                'drop_off' => $previous ? round(max(0, $previous - $reached) / $previous * 100, 1) : 0.0,
                'top' => false,
            ];
            $previous = $reached;

            return $row;
        });

        foreach ($rows->filter(fn ($r) => $r['drop_off'] > 0)->sortByDesc('drop_off')->take(3)->keys() as $key) {
            $rows[$key] = ['top' => true] + $rows[$key];
        }

        return ['enrolled' => $enrollments->count(), 'lessons' => $rows];
    }

    /** Average days from enrolment to completion, over the learners who completed the course. */
    public function completionTime(): array
    {
        $durations = $this->course->enrollments()->whereNotNull('completed_at')->get(['created_at', 'completed_at'])
            ->map(fn ($e) => max(0, $e->created_at->diffInSeconds($e->completed_at)) / 86400);

        return ['average_days' => $durations->isEmpty() ? null : round($durations->avg(), 1), 'learners' => $durations->count()];
    }

    /** Figures for the instructors' weekly email: the last 7 days, plus what is waiting for them. */
    public function weekly(): array
    {
        $since = now()->subDays(7);
        $enrollments = $this->course->enrollments();

        return [
            'new_enrollments' => (clone $enrollments)->where('created_at', '>=', $since)->count(),
            'completions' => (clone $enrollments)->where('completed_at', '>=', $since)->count(),
            'active' => $this->lastActivity()->only((clone $enrollments)->pluck('user_id')->all())->filter(fn ($at) => $at->gte($since))->count(),
            'inactive' => $this->inactive(14)->count(),
            'pending_assignments' => AssignmentSubmission::query()->whereIn('assignment_id', $this->course->assignments()->select('id'))
                ->where('status', AssignmentStatus::NotGraded)->count(),
            'pending_quizzes' => QuizSubmission::query()->whereIn('quiz_id', $this->course->quizzes()->select('id'))
                ->where('status', QuizSubmissionStatus::PendingReview)->count(),
        ];
    }
}
