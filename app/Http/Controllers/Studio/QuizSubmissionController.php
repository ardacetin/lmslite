<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Notifications\LmsNotification;
use App\Services\QuizGrader;
use Illuminate\Http\Request;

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
            'stats' => [
                'count' => $quiz->submissions()->count(),
                'average' => round((float) $quiz->submissions()->avg('percentage')),
                'passRate' => ($c = $quiz->submissions()->count()) ? round($quiz->submissions()->where('passed', true)->count() / $c * 100) : 0,
                'pending' => $quiz->submissions()->where('status', 'pending_review')->count(),
            ],
        ]);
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
