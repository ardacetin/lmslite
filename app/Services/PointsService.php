<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\PointTransaction;
use App\Models\QuizSubmission;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Awards points (XP) for learning actions. Each action pays once per learner: the ledger's unique
 * key (user, reason, subject) turns a repeat into a no-op, also when two requests race.
 */
class PointsService
{
    public const LESSON_COMPLETED = 'lesson_completed';

    public const QUIZ_PASSED = 'quiz_passed';

    public const QUIZ_HIGH_SCORE = 'quiz_high_score';

    public const ASSIGNMENT_PASSED = 'assignment_passed';

    public const COURSE_COMPLETED = 'course_completed';

    /** Reason => the setting that holds its point value. */
    public const SETTINGS = [
        self::LESSON_COMPLETED => 'points_lesson_completed',
        self::QUIZ_PASSED => 'points_quiz_passed',
        self::QUIZ_HIGH_SCORE => 'points_quiz_high_score',
        self::ASSIGNMENT_PASSED => 'points_assignment_passed',
        self::COURSE_COMPLETED => 'points_course_completed',
    ];

    /** A passed quiz with at least this score also earns the high score bonus. */
    public const HIGH_SCORE_PERCENTAGE = 90;

    public static function enabled(): bool
    {
        return (bool) setting('points_enabled');
    }

    public static function value(string $reason): int
    {
        return max(0, (int) setting(self::SETTINGS[$reason]));
    }

    public static function label(string $reason): string
    {
        return match ($reason) {
            self::LESSON_COMPLETED => __('Lesson completed'),
            self::QUIZ_PASSED => __('Quiz passed'),
            self::QUIZ_HIGH_SCORE => __('High quiz score'),
            self::ASSIGNMENT_PASSED => __('Assignment passed'),
            self::COURSE_COMPLETED => __('Course completed'),
            default => $reason,
        };
    }

    /** Record the points for an action; returns false when nothing was awarded (off, zero, or already paid). */
    public function award(User $user, string $reason, Model $subject, ?int $courseId = null, ?CarbonInterface $at = null): bool
    {
        $points = self::enabled() ? self::value($reason) : 0;
        if ($points <= 0) {
            return false;
        }

        return PointTransaction::query()->insertOrIgnore([
            'user_id' => $user->id,
            'course_id' => $courseId,
            'points' => $points,
            'reason' => $reason,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'created_at' => $at ?? now(),
        ]) > 0;
    }

    public function lessonCompleted(User $user, Lesson $lesson, ?CarbonInterface $at = null): void
    {
        $this->award($user, self::LESSON_COMPLETED, $lesson, $lesson->course_id, $at);
    }

    /** Points go to the quiz, not the attempt, so passing it again pays nothing. */
    public function quizSubmitted(QuizSubmission $submission, ?CarbonInterface $at = null): void
    {
        if (! $submission->passed) {
            return;
        }
        $submission->loadMissing('quiz', 'user');
        $quiz = $submission->quiz;
        $courseId = $submission->course_id ?? $quiz->course_id;

        $this->award($submission->user, self::QUIZ_PASSED, $quiz, $courseId, $at);
        if ((float) $submission->percentage >= self::HIGH_SCORE_PERCENTAGE) {
            $this->award($submission->user, self::QUIZ_HIGH_SCORE, $quiz, $courseId, $at);
        }
    }

    public function assignmentGraded(AssignmentSubmission $submission, ?CarbonInterface $at = null): void
    {
        if ($submission->status !== AssignmentStatus::Pass) {
            return;
        }
        $submission->loadMissing('assignment', 'lesson', 'user');
        $courseId = $submission->assignment->course_id ?? $submission->lesson?->course_id;

        $this->award($submission->user, self::ASSIGNMENT_PASSED, $submission->assignment, $courseId, $at);
    }

    public function courseCompleted(Enrollment $enrollment, ?CarbonInterface $at = null): void
    {
        $enrollment->loadMissing('course', 'user');
        $this->award($enrollment->user, self::COURSE_COMPLETED, $enrollment->course, $enrollment->course_id, $at);
    }

    public function total(User $user): int
    {
        return (int) PointTransaction::query()->where('user_id', $user->id)->sum('points');
    }

    /** @return Collection<int, PointTransaction> */
    public function recent(User $user, int $limit = 5): Collection
    {
        return PointTransaction::query()->where('user_id', $user->id)
            ->with('subject')->latest('created_at')->latest('id')->take($limit)->get();
    }
}
