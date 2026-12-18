<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Notifications\LmsNotification;
use App\Services\QuizGrader;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class QuizSubmissionController extends Controller
{
    public function index(Request $request, Quiz $quiz)
    {
        $this->authorize('review', $quiz);

        $submissions = $quiz->submissions()->with('user')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(25)->withQueryString();

        return view('studio.quizzes.submissions', [
            'quiz' => $quiz,
            'submissions' => $submissions,
            'learners' => $this->learnerAttempts($request, $quiz),
            'stats' => [
                'count' => $quiz->submissions()->count(),
                'average' => round((float) $quiz->submissions()->avg('percentage')),
                'passRate' => ($c = $quiz->submissions()->count()) ? round($quiz->submissions()->where('passed', true)->count() / $c * 100) : 0,
                'pending' => $quiz->submissions()->where('status', 'pending_review')->count(),
            ],
        ]);
    }

    /** Give one learner one more attempt than the quiz allows. */
    public function grantAttempt(Quiz $quiz, User $user)
    {
        $this->authorize('update', $quiz);
        abort_unless($quiz->submissions()->where('user_id', $user->id)->exists(), 404);

        $grant = $quiz->attemptGrants()->firstOrCreate(['user_id' => $user->id]);
        $grant->increment('extra_attempts');

        return back()->with('success', __(':name can make one more attempt.', ['name' => $user->name]));
    }

    /** Let a learner start over: past attempts stay on record but no longer count against the limit. */
    public function resetAttempts(Quiz $quiz, User $user)
    {
        $this->authorize('update', $quiz);
        abort_unless($quiz->submissions()->where('user_id', $user->id)->exists(), 404);

        $quiz->attemptGrants()->updateOrCreate(['user_id' => $user->id], [
            'extra_attempts' => 0,
            'forgiven_attempts' => $quiz->submissions()->where('user_id', $user->id)->count(),
        ]);

        return back()->with('success', __('Attempts of :name were reset.', ['name' => $user->name]));
    }

    /** Attempts used and allowed per learner, for quizzes with an attempt limit the user may change. */
    protected function learnerAttempts(Request $request, Quiz $quiz): Collection
    {
        if ($quiz->max_attempts === 0 || ! $request->user()->can('update', $quiz)) {
            return collect();
        }
        $grants = $quiz->attemptGrants()->get()->keyBy('user_id');
        $totals = $quiz->submissions()->toBase()->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $users = User::query()->whereIn('id', $totals->keys())->get()->keyBy('id');

        return $totals
            ->map(function ($total, $userId) use ($quiz, $grants, $users) {
                $grant = $grants->get($userId);

                return (object) [
                    'user' => $users[$userId],
                    'used' => max(0, $total - ($grant?->forgiven_attempts ?? 0)),
                    'allowed' => $quiz->max_attempts + ($grant?->extra_attempts ?? 0),
                ];
            })->sortBy(fn ($row) => $row->user->name)->values();
    }

    public function show(QuizSubmission $submission)
    {
        $this->authorize('review', $submission->quiz);
        $submission->load('quiz', 'user', 'answers.question.options');

        return view('studio.quizzes.review', ['submission' => $submission]);
    }

    public function update(Request $request, QuizSubmission $submission, QuizGrader $grader)
    {
        $this->authorize('review', $submission->quiz);
        abort_if($submission->user_id === $request->user()->id, 403, __('You cannot grade your own submission.'));

        $data = $request->validate([
            'reviews' => ['required', 'array'],
            'reviews.*.marks' => ['required', 'numeric', 'min:0'],
            'reviews.*.feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $reviews = collect($data['reviews'])->only($submission->answers()->pluck('id'))->all();
        $grader->review($submission, $reviews);

        $submission->user->notify(new LmsNotification(
            'Your quiz ":quiz" has been graded',
            ['quiz' => $submission->quiz->title],
            route('quizzes.result', $submission),
            'ri-file-list-3-line',
        ));

        return redirect()->route('studio.quizzes.submissions', $submission->quiz)->with('success', __('Review saved.'));
    }
}
