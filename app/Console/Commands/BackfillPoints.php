<?php

namespace App\Console\Commands;

use App\Enums\AssignmentStatus;
use App\Models\AssignmentSubmission;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\PointTransaction;
use App\Models\QuizSubmission;
use App\Services\PointsService;
use App\Support\Settings;
use Illuminate\Console\Command;

/**
 * Awards points for progress made before points existed. Safe to run again: an action that was
 * already rewarded is skipped, and the points are dated to when the learner earned them.
 */
class BackfillPoints extends Command
{
    protected $signature = 'lms:backfill-points {--once : Skip when a backfill already ran (used after deployments)}';

    protected $description = 'Award points for past lesson, quiz, assignment and course completions';

    public function handle(PointsService $points, Settings $settings): int
    {
        if (! PointsService::enabled()) {
            $this->warn('Points are turned off; nothing was awarded.');

            return self::SUCCESS;
        }
        if ($this->option('once') && $settings->get('points_backfilled')) {
            $this->line('Points were already backfilled.');

            return self::SUCCESS;
        }

        $before = PointTransaction::query()->count();

        LessonProgress::query()->whereHas('lesson')->with('lesson', 'user')
            ->chunkById(500, fn ($rows) => $rows->each(fn (LessonProgress $row) => $points->lessonCompleted($row->user, $row->lesson, $row->completed_at ?? $row->created_at)));

        // Oldest first, so a quiz passed twice is dated to the first pass.
        QuizSubmission::query()->where('passed', true)->whereHas('quiz')->with('quiz', 'user')
            ->chunkById(500, fn ($rows) => $rows->each(fn (QuizSubmission $row) => $points->quizSubmitted($row, $row->submitted_at ?? $row->created_at)));

        AssignmentSubmission::query()->where('status', AssignmentStatus::Pass)->whereHas('assignment')->with('assignment', 'lesson', 'user')
            ->chunkById(500, fn ($rows) => $rows->each(fn (AssignmentSubmission $row) => $points->assignmentGraded($row, $row->graded_at ?? $row->updated_at)));

        Enrollment::query()->whereNotNull('completed_at')->whereHas('course')->with('course', 'user')
            ->chunkById(500, fn ($rows) => $rows->each(fn (Enrollment $row) => $points->courseCompleted($row, $row->completed_at)));

        $added = PointTransaction::query()->count() - $before;
        $settings->set(['points_backfilled' => true]);
        $this->info("{$added} point entries added.");

        return self::SUCCESS;
    }
}
