<?php

namespace App\Http\Controllers\Studio;

use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $questions = Question::query()->withCount('options', 'quizzes')
            ->when(! $user->isModerator(), fn ($q) => $q->where('created_by', $user->id))
            ->when($request->query('q'), fn ($q, $s) => $q->where('question', 'like', "%{$s}%"))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest()->paginate(25)->withQueryString();

        return view('studio.questions.index', compact('questions'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Question::class);

        return view('studio.questions.form', ['question' => new Question(['type' => QuestionType::Single, 'marks' => 1]), 'quizId' => $request->query('quiz')]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Question::class);
        [$data, $options] = $this->validated($request);

        $question = DB::transaction(function () use ($request, $data, $options) {
            $question = Question::create($data + ['created_by' => $request->user()->id]);
            $this->syncOptions($question, $options);

            return $question;
        });

        // Created from a quiz editor → attach and go back there.
        if ($quizId = $request->input('quiz_id')) {
            $quiz = Quiz::find($quizId);
            if ($quiz && $request->user()->can('update', $quiz)) {
                $quiz->questions()->syncWithoutDetaching([$question->id => ['marks' => $question->marks, 'position' => $quiz->questions()->count()]]);

                return redirect()->route('studio.quizzes.edit', $quiz)->with('success', __('Question added to quiz.'));
            }
        }

        return redirect()->route('studio.questions.index')->with('success', __('Question created.'));
    }

    public function edit(Question $question)
    {
        $this->authorize('update', $question);

        return view('studio.questions.form', ['question' => $question->load('options'), 'quizId' => null]);
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('update', $question);
        [$data, $options] = $this->validated($request);

        DB::transaction(function () use ($question, $data, $options) {
            $question->update($data);
            $this->syncOptions($question, $options);
        });

        return redirect()->route('studio.questions.index')->with('success', __('Question saved.'));
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);
        $question->delete();

        return back()->with('success', __('Question deleted.'));
    }

    /** @return array{0: array, 1: array} */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:20000'],
            'type' => ['required', Rule::enum(QuestionType::class)],
            'marks' => ['required', 'integer', 'min:1', 'max:100'],
            'options' => ['nullable', 'array', 'max:10'],
            'options.*.text' => ['nullable', 'string', 'max:1000'],
            'options.*.explanation' => ['nullable', 'string', 'max:1000'],
            'options.*.is_correct' => ['nullable', 'boolean'],
        ]);

        $type = QuestionType::from($data['type']);
        $options = collect($data['options'] ?? [])->filter(fn ($o) => filled($o['text'] ?? null))->values();

        if (in_array($type, [QuestionType::Single, QuestionType::Multiple], true)) {
            if ($options->count() < 2) {
                throw ValidationException::withMessages(['options' => __('Add at least two options.')]);
            }
            $correct = $options->filter(fn ($o) => ! empty($o['is_correct']))->count();
            if ($correct === 0) {
                throw ValidationException::withMessages(['options' => __('Mark at least one option as correct.')]);
            }
            if ($type === QuestionType::Single && $correct > 1) {
                throw ValidationException::withMessages(['options' => __('Single choice questions can only have one correct option.')]);
            }
        } elseif ($type === QuestionType::UserInput) {
            if ($options->isEmpty()) {
                throw ValidationException::withMessages(['options' => __('Add at least one accepted answer.')]);
            }
            $options = $options->map(fn ($o) => ['text' => $o['text'], 'is_correct' => true, 'explanation' => null]);
        } else {
            $options = collect();
        }

        return [collect($data)->only(['question', 'type', 'marks'])->all(), $options->all()];
    }

    protected function syncOptions(Question $question, array $options): void
    {
        $question->options()->delete();
        foreach (array_values($options) as $i => $option) {
            $question->options()->create([
                'text' => $option['text'],
                'is_correct' => ! empty($option['is_correct']),
                'explanation' => $option['explanation'] ?? null,
                'position' => $i,
            ]);
        }
    }
}
