<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\LessonProgress;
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
            ->selectRaw('user_id, count(*) as done, max(completed_at) as last_at')->groupBy('user_id')->get()->keyBy('user_id');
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
                'last_activity' => isset($done[$e->user_id]) && $done[$e->user_id]->last_at ? Carbon::parse($done[$e->user_id]->last_at) : null,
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
}
