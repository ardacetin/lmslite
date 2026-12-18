@php use App\Enums\QuestionType; @endphp
<x-layouts.app :title="__('Review submission')" width="max-w-3xl">
    <x-ui.page-header :title="$submission->user->name" :description="$submission->quiz->title.' · '.$submission->submitted_at?->translatedFormat('d M Y H:i').' · '.trans_choice(':count question|:count questions', $submission->answers->count())">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Quizzes') => route('studio.quizzes.index'), $submission->quiz->title => route('studio.quizzes.submissions', $submission->quiz), __('Review') => null]" /></x-slot:breadcrumb>
        <x-slot:actions><x-ui.chip size="bold" :color="$submission->passed ? 'green' : ($submission->status->value === 'pending_review' ? 'yellow' : 'red')">%{{ round($submission->percentage) }}</x-ui.chip></x-slot:actions>
    </x-ui.page-header>

    @if ($submission->quiz->limit_questions_to || $submission->quiz->shuffle_questions)
        <x-ui.notification type="info" class="mt-6">{{ __('These are the questions this learner got, in the order they were shown.') }}</x-ui.notification>
    @endif
    <form method="POST" action="{{ route('studio.quiz-submissions.update', $submission) }}" class="mt-6 flex flex-col gap-4">
        @csrf @method('PUT')
        @foreach ($submission->answers as $answer)
            @php $q = $answer->question; $given = $answer->answer ?? []; @endphp
            <x-ui.card>
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="prose-lms">{!! $q->question_html !!}</div>
                    <x-ui.chip :color="$q->type->color()">{{ $q->type->label() }}</x-ui.chip>
                </div>
                @if ($q->hasChoices())
                    <ul class="flex flex-col gap-1 text-body-regular">
                        @foreach ($q->options as $option)
                            <li @class(['flex items-center gap-2 rounded-lg px-2 py-1', 'bg-status-lime-background text-status-lime-text' => $option->is_correct, 'bg-status-rose-background text-status-rose-text' => in_array($option->id, $given) && ! $option->is_correct, 'text-text-secondary' => ! $option->is_correct && ! in_array($option->id, $given)])>
                                <i class="{{ in_array($option->id, $given) ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line' }}"></i>{{ $option->text }}
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="whitespace-pre-line rounded-lg bg-background-secondary-default p-3 text-body-regular text-text-primary">{{ $given[0] ?? '—' }}</div>
                @endif
                <div class="mt-3 grid gap-3 sm:grid-cols-[120px_1fr]">
                    <x-ui.input type="number" step="0.5" min="0" :max="$answer->marks" name="reviews[{{ $answer->id }}][marks]" :label="__('Marks / :max', ['max' => rtrim(rtrim(number_format($answer->marks, 2), '0'), '.')])" :value="$answer->marks_awarded" />
                    <x-ui.input name="reviews[{{ $answer->id }}][feedback]" :label="__('Feedback')" :value="$answer->feedback" />
                </div>
            </x-ui.card>
        @endforeach
        <div class="flex justify-end"><x-ui.button icon="ri-save-line">{{ __('Save review') }}</x-ui.button></div>
    </form>
</x-layouts.app>
