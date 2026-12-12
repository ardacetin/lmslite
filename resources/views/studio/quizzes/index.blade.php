<x-layouts.app :title="__('Quizzes')">
    <x-ui.page-header :title="__('Quizzes')">
        <x-slot:actions>
            <x-ui.button :href="route('studio.questions.index')" variant="secondary" icon="ri-question-line">{{ __('Question Bank') }}</x-ui.button>
            <x-ui.button :href="route('studio.quizzes.create')" icon="ri-add-line">{{ __('New quiz') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="border-b border-separator-border p-3"><x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" /></form>
        @if ($quizzes->isEmpty())
            <x-ui.empty filterable icon="ri-file-list-3-line" :title="__('No quizzes yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Title') }}</th><th>{{ __('Course') }}</th><th>{{ __('Questions') }}</th><th>{{ __('Submissions') }}</th><th></th></x-slot:head>
                @foreach ($quizzes as $quiz)
                    <tr>
                        <td><a href="{{ route('studio.quizzes.edit', $quiz) }}" class="text-body-semibold text-text-primary hover:underline">{{ $quiz->title }}</a></td>
                        <td class="text-text-secondary">{{ $quiz->course?->title ?? '—' }}</td>
                        <td class="tabular-nums">{{ $quiz->questions_count }}</td>
                        <td><a href="{{ route('studio.quizzes.submissions', $quiz) }}" class="text-accent-600 hover:underline tabular-nums">{{ $quiz->submissions_count }}</a></td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="route('studio.quizzes.edit', $quiz)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $quizzes->links() }}
</x-layouts.app>
