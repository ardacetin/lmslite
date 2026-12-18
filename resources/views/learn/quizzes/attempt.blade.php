@php use App\Enums\QuestionType; @endphp
<x-layouts.app :title="$quiz->title" width="max-w-3xl">
    <div x-data="quizPlayer({ total: {{ $questions->count() }}, remainingSeconds: {{ $attempt->remainingSeconds() ?? 'null' }} })">
        <div class="sticky top-14 z-20 -mx-4 mb-5 bg-background-full/90 px-4 pt-2 pb-3 backdrop-blur">
        <div class="mb-3 flex items-center justify-between gap-3">
            <div>
                <h1 class="text-title-3-semibold text-text-primary">{{ $quiz->title }}</h1>
                <p class="text-body-regular text-text-secondary">{{ __('Question') }} <span x-text="index + 1"></span> / {{ $questions->count() }}@if ($attemptsAllowed) · {{ __('Attempt :number of :max', ['number' => $attemptNumber, 'max' => $attemptsAllowed]) }}@endif</p>
            </div>
            <template x-if="remaining !== null">
                <span class="flex items-center gap-1 rounded-lg bg-background-tertiary-default px-2.5 py-1 text-body-semibold tabular-nums" :class="remaining < 60 ? 'text-text-error-primary' : 'text-text-primary'"><i class="ri-timer-line"></i><span x-text="clock"></span></span>
            </template>
        </div>
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-border-button-default"><div class="h-full rounded-full bg-accent-500 transition-[width] duration-300" :style="`width: ${((index + 1) / total) * 100}%`"></div></div>
        </div>

        <form data-unsaved method="POST" action="{{ route('quizzes.submit', $quiz) }}" x-ref="form" onsubmit="return this.dataset.confirmed === '1' || confirm(@js(__('Submit your answers?')))">
            @csrf
            @if ($returnTo)<input type="hidden" name="return" value="{{ $returnTo }}">@endif

            @foreach ($questions as $i => $question)
                <div x-show="index === {{ $i }}" @if($i > 0) x-cloak @endif>
                    <x-ui.card>
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="prose-lms text-headline-regular">{!! $question->question_html !!}</div>
                            <x-ui.chip>{{ trans_choice(':count mark|:count marks', $question->pivot->marks) }}</x-ui.chip>
                        </div>
                        @switch($question->type)
                            @case(QuestionType::Single)
                                <div class="flex flex-col gap-2">
                                    @foreach ($question->options as $option)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-2lg border border-border-button-default p-3 hover:bg-background-secondary-hover has-[:checked]:border-accent-500 has-[:checked]:bg-accent-50 dark:has-[:checked]:bg-accent-950/40">
                                            <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" class="size-4 accent-accent-600">
                                            <span class="text-body-regular text-text-primary">{{ $option->text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break
                            @case(QuestionType::Multiple)
                                <p class="mb-2 text-caption-1-medium text-text-tertiary">{{ __('Select all that apply.') }}</p>
                                <div class="flex flex-col gap-2">
                                    @foreach ($question->options as $option)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-2lg border border-border-button-default p-3 hover:bg-background-secondary-hover has-[:checked]:border-accent-500 has-[:checked]:bg-accent-50 dark:has-[:checked]:bg-accent-950/40">
                                            <input type="checkbox" name="answers[{{ $question->id }}][]" value="{{ $option->id }}" class="size-4 rounded accent-accent-600">
                                            <span class="text-body-regular text-text-primary">{{ $option->text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @break
                            @case(QuestionType::UserInput)
                                <x-ui.input name="answers[{{ $question->id }}]" :placeholder="__('Type your answer')" autocomplete="off" />
                                @break
                            @default
                                <x-ui.textarea name="answers[{{ $question->id }}]" rows="6" :placeholder="__('Write your answer')" />
                        @endswitch
                    </x-ui.card>
                </div>
            @endforeach

            <div class="mt-5 flex items-center justify-between gap-2">
                <x-ui.button type="button" variant="secondary" icon="ri-arrow-left-line" @click="prev()" x-bind:disabled="index === 0">{{ __('Previous') }}</x-ui.button>
                <div class="flex gap-2">
                    <x-ui.button type="button" variant="secondary" iconRight="ri-arrow-right-line" @click="next()" x-show="index < total - 1">{{ __('Next') }}</x-ui.button>
                    <x-ui.button icon="ri-send-plane-line" x-show="index === total - 1">{{ __('Submit') }}</x-ui.button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
