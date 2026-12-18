<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Enums\QuizSubmissionStatus;
use App\Events\QuizSubmitted;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSubmission;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuizGrader
{
    /**
     * Draw the questions for a new attempt, keeping pivot marks. With "questions per attempt" set, a random subset
     * is drawn; it keeps the quiz order unless the questions are shuffled too.
     */
    public function questionsFor(Quiz $quiz): Collection
    {
        $questions = $quiz->questions()->with('options')->get();

        if ($quiz->limit_questions_to && $quiz->limit_questions_to < $questions->count()) {
            $drawn = $questions->random($quiz->limit_questions_to)->pluck('id');
            $questions = $questions->whereIn('id', $drawn);
        }
        if ($quiz->shuffle_questions) {
            $questions = $questions->shuffle();
        }

        return $questions->values();
    }

    /** Start an attempt: draw its questions and record the server-side start time. */
    public function start(Quiz $quiz, User $user): ?QuizAttempt
    {
        $questions = $this->questionsFor($quiz);
        if ($questions->isEmpty()) {
            return null;
        }

        return $quiz->attempts()->create([
            'user_id' => $user->id,
            'question_ids' => $questions->pluck('id')->all(),
            'started_at' => now(),
            'expires_at' => $quiz->duration_minutes ? now()->addMinutes($quiz->duration_minutes) : null,
        ]);
    }

    /** The questions of an attempt, in the order they were shown. */
    public function questionsOf(QuizAttempt $attempt): Collection
    {
        return $this->orderedQuestions($attempt->quiz, $attempt->question_ids);
    }

    /** Grade an attempt and close it. Late answers (past the time limit and its grace period) are not counted. */
    public function submitAttempt(QuizAttempt $attempt, array $answers): QuizSubmission
    {
        return DB::transaction(function () use ($attempt, $answers) {
            $submission = $this->grade($attempt->quiz, $attempt->user, $attempt->isLate() ? [] : $answers, $attempt->question_ids, $attempt->started_at);
            $attempt->update(['quiz_submission_id' => $submission->id]);

            return $submission;
        });
    }

    /**
     * Grade an attempt.
     *
     * @param  array<int, mixed>  $answers  question_id => option id | option ids[] | text
     * @param  array<int>  $questionIds  the questions that were presented in this attempt
     */
    public function grade(Quiz $quiz, User $user, array $answers, array $questionIds, ?CarbonInterface $startedAt = null): QuizSubmission
    {
        $questions = $this->orderedQuestions($quiz, $questionIds);

        return DB::transaction(function () use ($quiz, $user, $answers, $questions, $startedAt) {
            $submission = QuizSubmission::query()->create([
                'quiz_id' => $quiz->id,
                'user_id' => $user->id,
                'course_id' => $quiz->course_id,
                'started_at' => $startedAt ?? now(),
                'submitted_at' => now(),
            ]);

            foreach ($questions as $question) {
                $marks = (float) $question->pivot->marks;
                [$isCorrect, $awarded, $stored] = $this->gradeQuestion($quiz, $question, $answers[$question->id] ?? null, $marks);

                $submission->answers()->create([
                    'question_id' => $question->id,
                    'answer' => $stored,
                    'is_correct' => $isCorrect,
                    'marks' => $marks,
                    'marks_awarded' => $awarded,
                ]);
            }

            $this->recompute($submission);
            QuizSubmitted::dispatch($submission);

            return $submission;
        });
    }

    /** @param  array<int>  $questionIds */
    protected function orderedQuestions(Quiz $quiz, array $questionIds): Collection
    {
        $position = array_flip(array_values($questionIds));

        return $quiz->questions()->with('options')->whereIn('questions.id', $questionIds)->get()
            ->sortBy(fn (Question $question) => $position[$question->id])->values();
    }

    /** @return array{0: ?bool, 1: float, 2: array} */
    protected function gradeQuestion(Quiz $quiz, Question $question, mixed $raw, float $marks): array
    {
        $penalty = $quiz->negative_marking ? (float) $quiz->marks_to_cut : 0.0;

        switch ($question->type) {
            case QuestionType::Single:
                $chosen = $raw !== null && $raw !== '' ? (int) $raw : null;
                if ($chosen === null) {
                    return [false, 0.0, []];
                }
                $correct = $question->options->firstWhere('id', $chosen)?->is_correct === true;

                return [$correct, $correct ? $marks : -$penalty, [$chosen]];

            case QuestionType::Multiple:
                $chosen = collect((array) $raw)->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v) => (int) $v)->unique()->sort()->values();
                if ($chosen->isEmpty()) {
                    return [false, 0.0, []];
                }
                $expected = $question->options->where('is_correct', true)->pluck('id')->sort()->values();
                $correct = $chosen->all() === $expected->all();

                return [$correct, $correct ? $marks : -$penalty, $chosen->all()];

            case QuestionType::UserInput:
                $text = trim((string) $raw);
                if ($text === '') {
                    return [false, 0.0, []];
                }
                $normalized = Str::lower($text);
                $correct = $question->options->contains(fn ($o) => Str::lower(trim($o->text)) === $normalized);

                return [$correct, $correct ? $marks : -$penalty, [$text]];

            case QuestionType::OpenEnded:
            default:
                return [null, 0.0, [trim((string) $raw)]];
        }
    }

    /** Recalculate totals (after grading or manual review). */
    public function recompute(QuizSubmission $submission): QuizSubmission
    {
        $submission->load('answers.question', 'quiz');
        $outOf = (float) $submission->answers->sum('marks');
        $score = max(0, (float) $submission->answers->sum('marks_awarded'));
        $percentage = $outOf > 0 ? round($score / $outOf * 100, 2) : 0;
        $pending = $submission->answers->contains(fn ($a) => $a->is_correct === null && $a->question?->type === QuestionType::OpenEnded);

        $submission->update([
            'score' => $score,
            'score_out_of' => $outOf,
            'percentage' => $percentage,
            'passed' => ! $pending && $percentage >= $submission->quiz->passing_percentage,
            'status' => $pending ? QuizSubmissionStatus::PendingReview : QuizSubmissionStatus::Graded,
        ]);

        return $submission;
    }

    /**
     * Manual review of open-ended answers.
     *
     * @param  array<int, array{marks: float|int|string, feedback?: ?string}>  $reviews  answer_id => data
     */
    public function review(QuizSubmission $submission, array $reviews): QuizSubmission
    {
        foreach ($submission->answers as $answer) {
            if (! isset($reviews[$answer->id])) {
                continue;
            }
            $awarded = min((float) $answer->marks, max(0, (float) ($reviews[$answer->id]['marks'] ?? 0)));
            $answer->update([
                'marks_awarded' => $awarded,
                'is_correct' => $awarded >= (float) $answer->marks,
                'feedback' => $reviews[$answer->id]['feedback'] ?? null,
            ]);
        }

        $submission = $this->recompute($submission->fresh());
        QuizSubmitted::dispatch($submission);

        return $submission;
    }
}
