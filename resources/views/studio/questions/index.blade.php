<x-layouts.app :title="__('Question Bank')">
    <x-ui.page-header :title="__('Question Bank')" :description="__('Reusable questions for your quizzes.')">
        <x-slot:actions><x-ui.button :href="route('studio.questions.create')" icon="ri-add-line">{{ __('New question') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row">
            <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" />
            <div class="sm:w-48"><x-ui.select name="type" size="small" :options="\App\Enums\QuestionType::options()" :value="request('type')" :placeholder="__('All types')" onchange="this.form.submit()" /></div>
        </form>
        @if ($questions->isEmpty())
            <x-ui.empty filterable icon="ri-question-line" :title="__('No questions yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Question') }}</th><th>{{ __('Type') }}</th><th>{{ __('Marks') }}</th><th>{{ __('Used in') }}</th><th></th></x-slot:head>
                @foreach ($questions as $question)
                    <tr>
                        <td class="max-w-md"><a href="{{ route('studio.questions.edit', $question) }}" class="line-clamp-2 text-text-primary hover:underline">{{ \Illuminate\Support\Str::limit(strip_tags($question->question_html), 140) }}</a></td>
                        <td><x-ui.chip :color="$question->type->color()">{{ $question->type->label() }}</x-ui.chip></td>
                        <td class="tabular-nums">{{ $question->marks }}</td>
                        <td class="text-text-secondary">{{ trans_choice(':count quiz|:count quizzes', $question->quizzes_count) }}</td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="route('studio.questions.edit', $question)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                            <x-ui.confirm-form :action="route('studio.questions.destroy', $question)" method="DELETE" :confirm="__('Delete this question?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button></x-ui.confirm-form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $questions->links() }}
</x-layouts.app>
