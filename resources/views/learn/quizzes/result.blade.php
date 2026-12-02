@php use App\Enums\QuestionType; @endphp
<x-layouts.app :title="$quiz->title" width="max-w-3xl">
    <div class="flex flex-col gap-5">
        <x-ui.card>
            <div class="flex flex-col items-center gap-3 py-4 text-center">
                @if ($submission->status->value === 'pending_review')
                    <span class="flex size-14 items-center justify-center rounded-full bg-status-yellow-background text-status-yellow-text"><i class="ri-hourglass-2-line text-[28px]"></i></span>
                    <h1 class="text-title-2-semibold text-text-primary">{{ __('Submitted for review') }}</h1>
                    <p class="text-body-regular text-text-secondary">{{ __('Some answers need to be graded by an instructor. Your final score will be available soon.') }}</p>
                @elseif ($submission->passed)
                    <span class="flex size-14 items-center justify-center rounded-full bg-status-lime-background text-status-lime-text"><i class="ri-trophy-line text-[28px]"></i></span>
                    <h1 class="text-title-2-semibold text-text-primary">{{ __('Well done, you passed!') }}</h1>
                @else
                    <span class="flex size-14 items-center justify-center rounded-full bg-status-rose-background text-status-rose-text"><i class="ri-emotion-sad-line text-[28px]"></i></span>
                    <h1 class="text-title-2-semibold text-text-primary">{{ __('Not quite there yet') }}</h1>
                @endif
                <p class="text-display-4-semibold tabular-nums text-text-primary">%{{ round($submission->percentage) }}</p>
                <p class="text-body-regular text-text-secondary">{{ __(':score of :total marks · passing score :pass%', ['score' => rtrim(rtrim(number_format($submission->score, 2), '0'), '.'), 'total' => rtrim(rtrim(number_format($submission->score_out_of, 2), '0'), '.'), 'pass' => $quiz->passing_percentage]) }}</p>
                <div class="mt-2 flex flex-wrap justify-center gap-2">
                    @if ($returnTo)<x-ui.button :href="$returnTo" variant="secondary" icon="ri-arrow-left-line">{{ __('Back to lesson') }}</x-ui.button>@endif
                    @if ($canRetry)<x-ui.button :href="route('quizzes.attempt', ['quiz' => $quiz, 'return' => $returnTo])" icon="ri-restart-line">{{ __('Try again') }}</x-ui.button>@endif
                    <x-ui.button :href="route('quizzes.show', ['quiz' => $quiz, 'return' => $returnTo])" variant="ghost">{{ __('All attempts') }}</x-ui.button>
                </div>
            </div>
        </x-ui.card>

        @if ($quiz->show_answers)
            <h2 class="text-title-3-semibold text-text-primary">{{ __('Review answers') }}</h2>
            @foreach ($submission->answers as $answer)
                @php $q = $answer->question; $given = $answer->answer ?? []; @endphp
                <x-ui.card>
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div class="prose-lms">{!! $q->question_html !!}</div>
                        @if (is_null($answer->is_correct))<x-ui.chip color="yellow">{{ __('Pending') }}</x-ui.chip>
                        @elseif ($answer->is_correct)<x-ui.chip color="green" icon="ri-check-line">{{ rtrim(rtrim(number_format($answer->marks_awarded, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($answer->marks, 2), '0'), '.') }}</x-ui.chip>
                        @else<x-ui.chip color="red" icon="ri-close-line">{{ rtrim(rtrim(number_format($answer->marks_awarded, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($answer->marks, 2), '0'), '.') }}</x-ui.chip>@endif
                    </div>
                    @if ($q->hasChoices())
                        <ul class="flex flex-col gap-1.5">
                            @foreach ($q->options as $option)
                                @php $picked = in_array($option->id, $given); @endphp
                                <li @class(['flex items-start gap-2 rounded-lg px-3 py-2 text-body-regular',
                                    'bg-status-lime-background text-status-lime-text' => $option->is_correct,
                                    'bg-status-rose-background text-status-rose-text' => $picked && ! $option->is_correct,
                                    'text-text-secondary' => ! $picked && ! $option->is_correct])>
                                    <i @class(['mt-0.5', 'ri-checkbox-circle-fill' => $picked, 'ri-checkbox-blank-circle-line' => ! $picked])></i>
                                    <span class="flex-1">{{ $option->text }}@if ($option->explanation && ($picked || $option->is_correct))<span class="block text-caption-1-regular opacity-80">{{ $option->explanation }}</span>@endif</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-caption-1-medium text-text-tertiary">{{ __('Your answer') }}</p>
                        <p class="whitespace-pre-line text-body-regular text-text-primary">{{ $given[0] ?? '—' }}</p>
                        @if ($q->type === QuestionType::UserInput && $q->options->isNotEmpty())
                            <p class="mt-2 text-caption-1-medium text-text-tertiary">{{ __('Accepted answers') }}: <span class="text-text-secondary">{{ $q->options->pluck('text')->join(', ') }}</span></p>
                        @endif
                    @endif
                    @if ($answer->feedback)
                        <div class="mt-3 rounded-lg bg-background-secondary-default px-3 py-2 text-body-regular text-text-secondary"><span class="text-body-medium text-text-primary">{{ __('Feedback') }}:</span> {{ $answer->feedback }}</div>
                    @endif
                </x-ui.card>
            @endforeach
        @endif
    </div>
</x-layouts.app>
