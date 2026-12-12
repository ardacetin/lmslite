@php
    $initialOptions = old('options', $question->exists ? $question->options->map(fn ($o) => ['text' => $o->text, 'is_correct' => $o->is_correct, 'explanation' => $o->explanation])->all() : []);
    while (count($initialOptions) < 4) { $initialOptions[] = ['text' => '', 'is_correct' => false, 'explanation' => '']; }
    $type = old('type', $question->type?->value ?? 'single');
@endphp
<x-layouts.app :title="$question->exists ? __('Edit question') : __('New question')" width="max-w-3xl">
    <x-ui.page-header :title="$question->exists ? __('Edit question') : __('New question')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Question Bank') => route('studio.questions.index'), ($question->exists ? __('Edit question') : __('New question')) => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>

    <form data-unsaved method="POST" action="{{ $question->exists ? route('studio.questions.update', $question) : route('studio.questions.store') }}" class="mt-6"
          x-data="{ type: @js($type), options: @js(array_values($initialOptions)),
                    add() { if (this.options.length < 10) this.options.push({ text: '', is_correct: false, explanation: '' }) },
                    remove(i) { this.options.splice(i, 1) },
                    pick(i) { if (this.type === 'single') this.options.forEach((o, j) => o.is_correct = (i === j)) } }">
        @csrf
        @if ($question->exists) @method('PUT') @endif
        @if ($quizId)<input type="hidden" name="quiz_id" value="{{ $quizId }}">@endif
        <x-ui.card>
            <div class="flex flex-col gap-4">
                <x-ui.textarea name="question" :label="__('Question')" rows="4" :value="$question->question" required :hint="__('Markdown supported.')" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select name="type" :label="__('Type')" :options="\App\Enums\QuestionType::options()" :value="$type" x-model="type" />
                    <x-ui.input name="marks" type="number" min="1" max="100" :label="__('Marks')" :value="$question->marks ?? 1" required />
                </div>

                <div x-show="type !== 'open_ended'" class="flex flex-col gap-2">
                    <div class="flex items-center justify-between">
                        <span class="text-body-medium text-text-primary" x-text="type === 'user_input' ? @js(__('Accepted answers')) : @js(__('Options'))"></span>
                        <span class="text-caption-1-regular text-text-tertiary" x-show="type !== 'user_input'">{{ __('Tick the correct option(s).') }}</span>
                    </div>
                    @error('options')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                    <template x-for="(option, i) in options" :key="i">
                        <div class="flex items-start gap-2 rounded-2lg bg-background-secondary-default p-2">
                            <label x-show="type !== 'user_input'" class="mt-2 flex items-center">
                                <input type="hidden" :name="`options[${i}][is_correct]`" :value="option.is_correct ? 1 : 0">
                                <input type="checkbox" x-model="option.is_correct" @change="option.is_correct && pick(i)" class="size-4 accent-accent-600">
                            </label>
                            <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                                <input type="text" :name="`options[${i}][text]`" x-model="option.text" :placeholder="type === 'user_input' ? @js(__('Accepted answer')) : @js(__('Option')) + ' ' + (i + 1)" class="w-full rounded-lg bg-background-primary-default px-2.5 py-1.5 text-body-regular text-text-primary outline-none ring-1 ring-border-button-default focus:ring-2 focus:ring-border-button-active">
                                <input type="text" x-show="type !== 'user_input'" :name="`options[${i}][explanation]`" x-model="option.explanation" placeholder="{{ __('Explanation (optional)') }}" class="w-full rounded-lg bg-transparent px-2.5 py-1 text-body-2-regular text-text-secondary outline-none ring-1 ring-transparent focus:ring-border-button-default">
                            </div>
                            <button type="button" @click="remove(i)" class="mt-1.5 text-foreground-icon-tertiary hover:text-foreground-icon-error"><i class="ri-close-line text-[18px]"></i></button>
                        </div>
                    </template>
                    <div><x-ui.button type="button" variant="ghost" size="small" icon="ri-add-line" @click="add()">{{ __('Add option') }}</x-ui.button></div>
                </div>
                <x-ui.notification x-show="type === 'open_ended'" x-cloak type="info">{{ __('Open ended answers are graded manually by an instructor.') }}</x-ui.notification>
            </div>
            <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save question') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
