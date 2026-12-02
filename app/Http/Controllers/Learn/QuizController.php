<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\BatchAssessment;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Services\QuizGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class QuizController extends Controller
{
    public function __construct(protected QuizGrader $grader) {}

    public static function canTake(User $user, Quiz $quiz): bool
    {
        if ($user->isModerator() || $quiz->isEditableBy($user)) {
            return true;
        }
        if ($quiz->course_id && $user->enrollments()->where('course_id', $quiz->course_id)->exists()) {
            return true;
        }
        if ($quiz->lessons()->whereIn('course_id', $user->enrollments()->select('course_id'))->exists()) {
            return true;
        }

        return BatchAssessment::query()
            ->where('assessable_type', 'quiz')->where('assessable_id', $quiz->id)
            ->whereIn('batch_id', $user->batchEnrollments()->select('batch_id'))
            ->exists();
    }

    public function show(Request $request, Quiz $quiz)
    {
        abort_unless(self::canTake($request->user(), $quiz), 403);

        return view('learn.quizzes.show', [
            'quiz' => $quiz->loadCount('questions'),
            'submissions' => $quiz->submissions()->where('user_id', $request->user()->id)->latest()->get(),
            'canAttempt' => $quiz->canAttempt($request->user()),
            'totalMarks' => $quiz->totalMarks(),
            'returnTo' => $this->safeReturn($request),
        ]);
    }

    public function attempt(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless(self::canTake($user, $quiz), 403);

        if (! $quiz->canAttempt($user)) {
            return redirect()->route('quizzes.show', $quiz)->with('error', __('You cannot attempt this quiz now.'));
        }

        $questions = $this->grader->questionsFor($quiz);
        if ($questions->isEmpty()) {
            return redirect()->route('quizzes.show', $quiz)->with('error', __('This quiz has no questions yet.'));
        }

        $request->session()->put("quiz_attempt.{$quiz->id}", [
            'questions' => $questions->pluck('id')->all(),
            'started_at' => now()->toIso8601String(),
        ]);

        return view('learn.quizzes.attempt', [
            'quiz' => $quiz,
            'questions' => $questions,
            'returnTo' => $this->safeReturn($request),
        ]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $user = $request->user();
        abort_unless(self::canTake($user, $quiz), 403);

        $attempt = $request->session()->pull("quiz_attempt.{$quiz->id}");
        if (! $attempt || ! $quiz->canAttempt($user)) {
            return redirect()->route('quizzes.show', $quiz)->with('error', __('Your quiz session has expired. Please start again.'));
        }

        $data = $request->validate(['answers' => ['nullable', 'array']]);
        $startedAt = Carbon::parse($attempt['started_at']);

        // The timer runs in the browser; the server enforces it too (with a short grace for slow
        // connections). A late attempt still counts, but without its answers.
        $answers = $data['answers'] ?? [];
        if ($quiz->duration_minutes && now()->gt($startedAt->copy()->addMinutes($quiz->duration_minutes)->addSeconds(90))) {
            $answers = [];
            session()->flash('error', __('Time was up, so the answers of this attempt were not accepted.'));
        }

        // One submission at a time per learner and quiz, so parallel requests cannot exceed the attempt limit.
        $submission = Cache::lock("quiz-submit:{$quiz->id}:{$user->id}", 30)->block(10, function () use ($quiz, $user, $answers, $attempt, $startedAt) {
            abort_unless($quiz->canAttempt($user), 409);

            return $this->grader->grade($quiz, $user, $answers, $attempt['questions'], $startedAt);
        });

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

    /** Only allow same-site relative return paths. */
    protected function safeReturn(Request $request): ?string
    {
        $return = (string) $request->input('return', '');

        return str_starts_with($return, '/') && ! str_starts_with($return, '//') ? $return : null;
    }
}
