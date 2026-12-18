<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\BatchAssessment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Services\ProgressService;
use App\Services\QuizGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuizController extends Controller
{
    public function __construct(protected QuizGrader $grader) {}

    public static function canTake(User $user, Quiz $quiz): bool
    {
        if ($user->isModerator() || $quiz->isEditableBy($user)) {
            return true;
        }
        $inBatch = fn () => BatchAssessment::query()
            ->where('assessable_type', 'quiz')->where('assessable_id', $quiz->id)
            ->whereIn('batch_id', $user->batchEnrollments()->select('batch_id'))
            ->exists();

        // Inside a lesson, the quiz opens when the lesson is released (drip release).
        $lessons = $quiz->lessons()->whereIn('course_id', $user->enrollments()->select('course_id'))->get();
        if ($lessons->isNotEmpty()) {
            return app(ProgressService::class)->anyReleased($user, $lessons) || $inBatch();
        }
        if ($quiz->course_id && $user->enrollments()->where('course_id', $quiz->course_id)->exists()) {
            return true;
        }

        return $inBatch();
    }

    public function show(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless(self::canTake($user, $quiz), 403);
        $openAttempt = Cache::lock($this->lockKey($quiz, $user), 30)->block(10, fn () => $this->openAttempt($quiz, $user));
        $grant = $quiz->grantFor($user);

        return view('learn.quizzes.show', [
            'quiz' => $quiz->loadCount('questions'),
            'submissions' => $quiz->submissions()->where('user_id', $user->id)->latest()->get(),
            'canAttempt' => $openAttempt !== null || $quiz->canAttempt($user),
            'resuming' => $openAttempt !== null,
            'attemptsUsed' => $quiz->attemptsBy($user, $grant),
            'attemptsAllowed' => $quiz->allowedAttempts($user, $grant),
            'returnTo' => $this->safeReturn($request),
        ]);
    }

    public function attempt(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless(self::canTake($user, $quiz), 403);

        // Reloading the page resumes the running attempt: same questions, same clock.
        $attempt = Cache::lock($this->lockKey($quiz, $user), 30)->block(10, function () use ($quiz, $user) {
            return $this->openAttempt($quiz, $user) ?? ($quiz->canAttempt($user) ? $this->grader->start($quiz, $user) : false);
        });

        if ($attempt === false) {
            return redirect()->route('quizzes.show', $quiz)->with('error', __('You cannot attempt this quiz now.'));
        }
        if ($attempt === null) {
            return redirect()->route('quizzes.show', $quiz)->with('error', __('This quiz has no questions yet.'));
        }

        $grant = $quiz->grantFor($user);

        return view('learn.quizzes.attempt', [
            'quiz' => $quiz,
            'attempt' => $attempt,
            'questions' => $this->grader->questionsOf($attempt),
            'attemptNumber' => $quiz->attemptsBy($user, $grant) + 1,
            'attemptsAllowed' => $quiz->allowedAttempts($user, $grant),
            'returnTo' => $this->safeReturn($request),
        ]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless(self::canTake($user, $quiz), 403);
        $data = $request->validate(['answers' => ['nullable', 'array']]);

        // One submission at a time per learner and quiz, so a double submit cannot grade the attempt twice.
        $submission = Cache::lock($this->lockKey($quiz, $user), 30)->block(10, function () use ($quiz, $user, $data) {
            $attempt = $quiz->attempts()->open()->where('user_id', $user->id)->latest('id')->first();
            if (! $attempt) {
                return null;
            }

            // The clock runs in the browser and submits at zero; the server enforces it too, with a short grace
            // period for slow connections. A later submit still uses up the attempt, but without its answers.
            if ($attempt->isLate()) {
                session()->flash('error', __('Time was up, so the answers of this attempt were not accepted.'));
            }

            return $this->grader->submitAttempt($attempt, $data['answers'] ?? []);
        });

        if (! $submission) {
            return redirect()->route('quizzes.show', $quiz)->with('error', __('Your quiz session has expired. Please start again.'));
        }

        return redirect()->route('quizzes.result', ['submission' => $submission, 'return' => $this->safeReturn($request)]);
    }

    public function result(Request $request, QuizSubmission $submission)
    {
        $user = $request->user();
        abort_unless($submission->user_id === $user->id || $user->can('review', $submission->quiz), 403);

        $submission->load('quiz', 'answers.question.options');

        return view('learn.quizzes.result', [
            'submission' => $submission,
            'quiz' => $submission->quiz,
            'returnTo' => $this->safeReturn($request),
            'canRetry' => $submission->user_id === $user->id && $submission->quiz->canAttempt($user),
        ]);
    }

    /**
     * The learner's running attempt. One whose time ran out without a submit (tab closed, connection lost) is
     * closed here and graded with no answers, so it still counts as an attempt.
     */
    protected function openAttempt(Quiz $quiz, User $user): ?QuizAttempt
    {
        $attempt = $quiz->attempts()->open()->where('user_id', $user->id)->latest('id')->first();
        if ($attempt?->isLate()) {
            $this->grader->submitAttempt($attempt, []);

            return null;
        }

        return $attempt;
    }

    protected function lockKey(Quiz $quiz, User $user): string
    {
        return "quiz-attempt:{$quiz->id}:{$user->id}";
    }

    /** Only allow same-site relative return paths. */
    protected function safeReturn(Request $request): ?string
    {
        $return = (string) $request->input('return', '');

        return str_starts_with($return, '/') && ! str_starts_with($return, '//') ? $return : null;
    }
}
