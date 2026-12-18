<x-layouts.app :title="$quiz->exists ? $quiz->title : __('New quiz')" width="max-w-5xl">
    <x-ui.page-header :title="$quiz->exists ? $quiz->title : __('New quiz')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Quizzes') => route('studio.quizzes.index'), ($quiz->exists ? $quiz->title : __('New quiz')) => null]" /></x-slot:breadcrumb>
        @if ($quiz->exists)
            <x-slot:actions>
                <x-ui.button :href="route('studio.quizzes.submissions', $quiz)" variant="secondary" icon="ri-bar-chart-box-line">{{ __('Submissions') }}</x-ui.button>
                <x-ui.button :href="route('quizzes.show', $quiz)" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('Preview') }}</x-ui.button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_340px]">
        <div class="flex min-w-0 flex-col gap-5">
            @if ($quiz->exists)
                <x-ui.card :title="__('Questions')" :description="trans_choice(':count question|:count questions', $quiz->questions->count()).' · '.__(':marks marks total', ['marks' => $quiz->questions->sum('pivot.marks')])" :padding="false">
                    <x-slot:actions>
                        <x-ui.button :href="route('studio.questions.create', ['quiz' => $quiz->id])" size="small" icon="ri-add-line">{{ __('New question') }}</x-ui.button>
                        <x-ui.button type="button" size="small" variant="secondary" icon="ri-database-2-line" x-data @click="$dispatch('open-modal', 'bank')">{{ __('From bank') }}</x-ui.button>
                    </x-slot:actions>
                    @if ($quiz->questions->isEmpty())
                        <x-ui.empty icon="ri-question-line" :title="__('No questions yet')" :description="__('Create a new question or pick from your question bank.')" />
                    @else
                        <form method="POST" action="{{ route('studio.quizzes.questions.update', $quiz) }}" x-data="{ reindex() { [...$refs.list.children].forEach((li, i) => li.querySelector('[data-position]').value = i) } }">
                            @csrf @method('PUT')
                            <ol x-ref="list" x-sort="reindex()" class="divide-y divide-separator-border">
                                @foreach ($quiz->questions as $question)
                                    <li x-sort:item="{{ $question->id }}" class="flex items-start gap-3 px-4 py-3">
                                        <i class="ri-draggable mt-1 cursor-grab text-foreground-icon-quaternary"></i>
                                        <input type="hidden" data-position name="questions[{{ $question->id }}][position]" value="{{ $loop->index }}">
                                        <div class="min-w-0 flex-1">
                                            <div class="line-clamp-2 text-body-medium text-text-primary">{{ \Illuminate\Support\Str::limit(strip_tags($question->question_html), 200) }}</div>
                                            <div class="mt-1 flex items-center gap-2"><x-ui.chip :color="$question->type->color()">{{ $question->type->label() }}</x-ui.chip>
                                                @if ($question->hasChoices())<span class="text-caption-1-regular text-text-tertiary">{{ trans_choice(':count option|:count options', $question->options->count()) }}</span>@endif
                                            </div>
                                        </div>
                                        <div class="w-20" x-sort:ignore><x-ui.input type="number" size="small" min="1" max="100" name="questions[{{ $question->id }}][marks]" :value="$question->pivot->marks" /></div>
                                        <div class="flex" x-sort:ignore>
                                            <x-ui.button :href="route('studio.questions.edit', $question)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                                            <x-ui.button type="submit" form="detach-{{ $question->id }}" variant="ghost" size="small" icon="ri-close-line" icon-only>{{ __('Remove') }}</x-ui.button>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                            <div class="flex justify-end border-t border-separator-border px-4 py-3"><x-ui.button size="small" variant="secondary" icon="ri-save-line">{{ __('Save marks & order') }}</x-ui.button></div>
                        </form>
                        @foreach ($quiz->questions as $question)
                            <form id="detach-{{ $question->id }}" method="POST" action="{{ route('studio.quizzes.questions.detach', [$quiz, $question]) }}" onsubmit="return confirm(@js(__('Remove this question from the quiz?')))">@csrf @method('DELETE')</form>
                        @endforeach
                    @endif
                </x-ui.card>
            @else
                <x-ui.card><x-ui.empty icon="ri-file-list-3-line" :title="__('Save the quiz first')" :description="__('You can add questions after creating the quiz.')" /></x-ui.card>
            @endif
        </div>

        <form data-unsaved method="POST" action="{{ $quiz->exists ? route('studio.quizzes.update', $quiz) : route('studio.quizzes.store') }}">
            @csrf
            @if ($quiz->exists) @method('PUT') @endif
            <x-ui.card :title="__('Settings')">
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$quiz->title" required />
                    <x-ui.select name="course_id" :label="__('Course')" :options="$courses" :value="$quiz->course_id" :placeholder="__('None')" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.input name="passing_percentage" type="number" min="0" max="100" :label="__('Passing %')" :value="$quiz->passing_percentage" required />
                        <x-ui.input name="max_attempts" type="number" min="0" max="100" :label="__('Max attempts')" :value="$quiz->max_attempts" :hint="__('0 = unlimited')" required />
                    </div>
                    <x-ui.input name="duration_minutes" type="number" min="1" max="600" :label="__('Time limit (min)')" :value="$quiz->duration_minutes" :hint="__('Leave empty for no limit. The clock keeps running if the learner leaves, and answers are submitted when time is up.')" />
                    <x-ui.input name="limit_questions_to" type="number" min="1" :max="$quiz->exists ? $quiz->questions->count() : null" :label="__('Random questions per attempt')" :value="$quiz->limit_questions_to" :hint="__('Leave empty to use all questions. Otherwise each attempt draws this many at random from the questions of this quiz.')" />
                    <x-ui.switch name="shuffle_questions" :checked="$quiz->shuffle_questions" :label="__('Shuffle questions')" />
                    <x-ui.switch name="show_answers" :checked="$quiz->show_answers" :label="__('Show answers after submission')" />
                    <x-ui.switch name="show_submission_history" :checked="$quiz->show_submission_history" :label="__('Show all attempts to learner')" />
                    <x-ui.switch name="negative_marking" :checked="$quiz->negative_marking" :label="__('Negative marking')" />
                    <x-ui.input name="marks_to_cut" type="number" step="0.25" min="0" :label="__('Marks deducted per wrong answer')" :value="$quiz->marks_to_cut ?? 0" />
                    <div class="grid grid-cols-1 gap-3">
                        <x-ui.input name="schedule_start" type="datetime-local" :label="__('Opens at')" :value="$quiz->schedule_start?->format('Y-m-d\TH:i')" />
                        <x-ui.input name="schedule_end" type="datetime-local" :label="__('Closes at')" :value="$quiz->schedule_end?->format('Y-m-d\TH:i')" />
                    </div>
                </div>
                <x-slot:footer>
                    @if ($quiz->exists)<button type="submit" form="delete-quiz" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>@endif
                    <x-ui.button icon="ri-save-line">{{ $quiz->exists ? __('Save') : __('Create quiz') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </form>
    </div>

    @if ($quiz->exists)
        <form id="delete-quiz" method="POST" action="{{ route('studio.quizzes.destroy', $quiz) }}" onsubmit="return confirm(@js(__('Delete this quiz?')))">@csrf @method('DELETE')</form>
        <x-ui.modal name="bank" :title="__('Add from question bank')" max-width="max-w-2xl">
            <form method="POST" action="{{ route('studio.quizzes.questions.attach', $quiz) }}" class="flex flex-col gap-3" x-data="{ filter: '' }">
                @csrf
                <x-ui.input name="_filter" size="small" icon="ri-search-line" :placeholder="__('Filter…')" x-model="filter" />
                <div class="max-h-[50vh] overflow-y-auto rounded-2lg border border-border-button-default">
                    @forelse ($bank as $question)
                        @php $text = \Illuminate\Support\Str::limit(strip_tags($question->question_html), 160); @endphp
                        <label class="flex cursor-pointer items-start gap-3 border-b border-separator-border px-3 py-2 last:border-0 hover:bg-background-secondary-hover" x-show="!filter || @js(mb_strtolower($text)).includes(filter.toLowerCase())">
                            <input type="checkbox" name="question_ids[]" value="{{ $question->id }}" class="mt-1 size-4 accent-accent-600">
                            <span class="min-w-0 flex-1 text-body-regular text-text-primary">{{ $text }}</span>
                            <x-ui.chip :color="$question->type->color()">{{ $question->type->label() }}</x-ui.chip>
                        </label>
                    @empty
                        <p class="p-4 text-body-regular text-text-tertiary">{{ __('Your question bank is empty.') }}</p>
                    @endforelse
                </div>
                <div class="flex justify-end"><x-ui.button icon="ri-add-line">{{ __('Add selected') }}</x-ui.button></div>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.app>
