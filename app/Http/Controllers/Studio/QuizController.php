<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $quizzes = Quiz::query()->with('course')->withCount('questions', 'submissions')
            ->when(! $user->isModerator(), fn ($q) => $q->where(fn ($w) => $w->where('created_by', $user->id)
                ->orWhereIn('course_id', $user->instructedCourses()->select('courses.id'))))
            ->when($request->query('q'), fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->latest()->paginate(20)->withQueryString();

        return view('studio.quizzes.index', compact('quizzes'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Quiz::class);

        return view('studio.quizzes.form', [
            'quiz' => new Quiz(['course_id' => $request->query('course_id'), 'passing_percentage' => 50, 'max_attempts' => 0, 'show_answers' => true]),
            'courses' => $this->courseOptions($request),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Quiz::class);
        $quiz = Quiz::create($this->validated($request, new Quiz) + ['created_by' => $request->user()->id]);

        return redirect()->route('studio.quizzes.edit', $quiz)->with('success', __('Quiz created. Now add questions.'));
    }

    public function edit(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $quiz->load('questions.options');

        $bank = Question::query()
            ->whereNotIn('id', $quiz->questions->pluck('id'))
            ->when(! $request->user()->isModerator(), fn ($q) => $q->where('created_by', $request->user()->id))
            ->latest()->take(200)->get();

        return view('studio.quizzes.form', [
            'quiz' => $quiz,
            'courses' => $this->courseOptions($request),
            'bank' => $bank,
        ]);
    }

    public function update(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $quiz->update($this->validated($request, $quiz));

        return back()->with('success', __('Quiz saved.'));
    }

    public function destroy(Quiz $quiz)
    {
        $this->authorize('delete', $quiz);
        $quiz->delete();

        return redirect()->route('studio.quizzes.index')->with('success', __('Quiz deleted.'));
    }

    public function attachQuestion(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $data = $request->validate(['question_ids' => ['required', 'array'], 'question_ids.*' => ['integer', 'exists:questions,id']]);

        $position = $quiz->questions()->count();
        foreach (Question::whereIn('id', $data['question_ids'])->get() as $question) {
            if ($request->user()->can('update', $question) || $request->user()->isModerator()) {
                $quiz->questions()->syncWithoutDetaching([$question->id => ['marks' => $question->marks, 'position' => $position++]]);
            }
        }

        return back()->with('success', __('Questions added.'));
    }

    /** Update marks & order: questions[question_id] = {marks, position} */
    public function updateQuestions(Request $request, Quiz $quiz)
    {
        $this->authorize('update', $quiz);
        $data = $request->validate([
            'questions' => ['required', 'array'],
            'questions.*.marks' => ['required', 'integer', 'min:1', 'max:100'],
            'questions.*.position' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($data['questions'] as $questionId => $pivot) {
            $quiz->questions()->updateExistingPivot($questionId, $pivot);
        }

        return back()->with('success', __('Questions updated.'));
    }

    public function detachQuestion(Quiz $quiz, Question $question)
    {
        $this->authorize('update', $quiz);
        $quiz->questions()->detach($question->id);

        return back()->with('success', __('Question removed from quiz.'));
    }

    protected function validated(Request $request, Quiz $quiz): array
    {
        // The random draw cannot ask for more questions than the quiz has (a new quiz has none yet).
        $questionCount = $quiz->exists ? $quiz->questions()->count() : 0;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'max_attempts' => ['required', 'integer', 'min:0', 'max:100'],
            'passing_percentage' => ['required', 'integer', 'min:0', 'max:100'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'limit_questions_to' => ['nullable', 'integer', 'min:1', ...($questionCount ? ['max:'.$questionCount] : [])],
            'marks_to_cut' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'show_answers' => ['boolean'],
            'show_submission_history' => ['boolean'],
            'shuffle_questions' => ['boolean'],
            'negative_marking' => ['boolean'],
            'schedule_start' => ['nullable', 'date'],
            'schedule_end' => ['nullable', 'date', 'after:schedule_start'],
        ], [
            'limit_questions_to.max' => trans_choice('The quiz has only :count question.|The quiz has only :count questions.', $questionCount),
        ]);

        if (! empty($data['course_id']) && ! $request->user()->can('update', Course::find($data['course_id']))) {
            $data['course_id'] = null;
        }
        $data['marks_to_cut'] = $data['marks_to_cut'] ?? 0;

        return $data;
    }

    protected function courseOptions(Request $request)
    {
        $user = $request->user();

        return ($user->isModerator() ? Course::query() : $user->instructedCourses())->orderBy('title')->pluck('title', 'courses.id');
    }
}
