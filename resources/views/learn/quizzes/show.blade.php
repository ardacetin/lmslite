<x-layouts.app :title="$quiz->title" width="max-w-3xl">
    <x-ui.page-header :title="$quiz->title" class="mb-6">
        <x-slot:breadcrumb>
            @if ($returnTo)
                <a href="{{ $returnTo }}" class="flex items-center gap-1 text-body-medium text-text-secondary hover:text-text-primary"><i class="ri-arrow-left-line rtl:-scale-x-100"></i>{{ __('Back to lesson') }}</a>
            @endif
        </x-slot:breadcrumb>
    </x-ui.page-header>

    <div class="flex flex-col gap-4">
        <x-ui.card>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div><p class="text-caption-1-medium text-text-tertiary">{{ __('Questions') }}</p><p class="text-headline-semibold text-text-primary">{{ $quiz->limit_questions_to ? min($quiz->limit_questions_to, $quiz->questions_count) : $quiz->questions_count }}</p></div>
                <div><p class="text-caption-1-medium text-text-tertiary">{{ __('Passing score') }}</p><p class="text-headline-semibold text-text-primary">%{{ $quiz->passing_percentage }}</p></div>
                <div><p class="text-caption-1-medium text-text-tertiary">{{ __('Time limit') }}</p><p class="text-headline-semibold text-text-primary">{{ $quiz->duration_minutes ? __(':min min', ['min' => $quiz->duration_minutes]) : __('None') }}</p></div>
                <div><p class="text-caption-1-medium text-text-tertiary">{{ __('Attempts') }}</p><p class="text-headline-semibold text-text-primary">{{ $attemptsAllowed ? __(':used of :max', ['used' => $attemptsUsed, 'max' => $attemptsAllowed]) : $attemptsUsed.' / ∞' }}</p></div>
            </div>
            @if ($quiz->negative_marking)
                <x-ui.notification type="info" class="mt-4">{{ __('Negative marking: :marks mark(s) are deducted for each wrong answer.', ['marks' => $quiz->marks_to_cut]) }}</x-ui.notification>
            @endif
            @if ($quiz->limit_questions_to && $quiz->limit_questions_to < $quiz->questions_count)
                <x-ui.notification type="info" class="mt-4">{{ __('Each attempt draws :count random questions from a pool of :total.', ['count' => $quiz->limit_questions_to, 'total' => $quiz->questions_count]) }}</x-ui.notification>
            @endif
            @if ($resuming)
                <x-ui.notification type="info" class="mt-4">{{ __('You have an attempt in progress. Resume it to see the same questions.') }}@if ($quiz->duration_minutes) {{ __('The clock keeps running while you are away.') }}@endif</x-ui.notification>
            @elseif ($quiz->duration_minutes && $canAttempt)
                <x-ui.notification type="info" class="mt-4">{{ __('The clock starts when you start the quiz and keeps running if you leave the page. Your answers are submitted when time is up.') }}</x-ui.notification>
            @endif
            @if (! $quiz->isOpen())
                <x-ui.notification type="error" class="mt-4">{{ __('This quiz is not open right now.') }}
                    @if ($quiz->schedule_start) {{ __('Opens: :date', ['date' => $quiz->schedule_start->translatedFormat('d M Y H:i')]) }} @endif
                    @if ($quiz->schedule_end) {{ __('Closes: :date', ['date' => $quiz->schedule_end->translatedFormat('d M Y H:i')]) }} @endif
                </x-ui.notification>
            @endif
            <x-slot:footer>
                @if ($canAttempt)
                    <x-ui.button :href="route('quizzes.attempt', ['quiz' => $quiz, 'return' => $returnTo])" icon="ri-play-fill">{{ $resuming ? __('Resume quiz') : ($submissions->isEmpty() ? __('Start quiz') : __('Try again')) }}</x-ui.button>
                @else
                    <span class="text-body-medium text-text-tertiary">{{ __('No attempts left.') }}</span>
                @endif
            </x-slot:footer>
        </x-ui.card>

        @if ($submissions->isNotEmpty())
            <x-ui.card :title="__('Your attempts')" :padding="false">
                <x-ui.table>
                    <x-slot:head><th>#</th><th>{{ __('Date') }}</th><th>{{ __('Score') }}</th><th>{{ __('Result') }}</th><th></th></x-slot:head>
                    @foreach ($submissions as $s)
                        <tr>
                            <td>{{ $submissions->count() - $loop->index }}</td>
                            <td>{{ $s->submitted_at?->translatedFormat('d M Y H:i') }}</td>
                            <td class="tabular-nums">{{ rtrim(rtrim(number_format($s->score, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($s->score_out_of, 2), '0'), '.') }} (%{{ round($s->percentage) }})</td>
                            <td>
                                @if ($s->status->value === 'pending_review')<x-ui.chip color="yellow">{{ __('Pending Review') }}</x-ui.chip>
                                @elseif ($s->passed)<x-ui.chip color="green">{{ __('Passed') }}</x-ui.chip>
                                @else<x-ui.chip color="red">{{ __('Failed') }}</x-ui.chip>@endif
                            </td>
                            <td class="text-end">@if ($quiz->show_submission_history || $loop->first)<a href="{{ route('quizzes.result', ['submission' => $s, 'return' => $returnTo]) }}" class="text-body-medium text-accent-600 hover:underline">{{ __('View') }}</a>@endif</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
