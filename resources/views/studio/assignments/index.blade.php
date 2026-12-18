<x-layouts.app :title="__('Assignments')">
    <x-ui.page-header :title="__('Assignments')">
        <x-slot:actions>
            <x-ui.button :href="route('studio.assignment-submissions.index')" variant="secondary" icon="ri-inbox-line">{{ __('Submissions to grade') }}</x-ui.button>
            @can('teach')<x-ui.button :href="route('studio.assignments.create')" icon="ri-add-line">{{ __('New assignment') }}</x-ui.button>@endcan
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="border-b border-separator-border p-3"><x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" /></form>
        @if ($assignments->isEmpty())
            <x-ui.empty filterable icon="ri-draft-line" :title="__('No assignments yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Title') }}</th><th>{{ __('Type') }}</th><th>{{ __('Course') }}</th><th>{{ __('Due at') }}</th><th>{{ __('Submissions') }}</th><th></th></x-slot:head>
                @foreach ($assignments as $assignment)
                    <tr>
                        <td><a href="{{ route('studio.assignments.edit', $assignment) }}" class="text-body-semibold text-text-primary hover:underline">{{ $assignment->title }}</a></td>
                        <td><x-ui.chip :color="$assignment->type->color()">{{ $assignment->type->label() }}</x-ui.chip></td>
                        <td class="text-text-secondary">{{ $assignment->course?->title ?? '—' }}</td>
                        <td class="whitespace-nowrap tabular-nums text-text-secondary">{{ $assignment->due_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                        <td>
                            <a href="{{ route('studio.assignment-submissions.index', ['assignment' => $assignment->id, 'status' => 'all']) }}" class="text-accent-600 hover:underline tabular-nums">{{ $assignment->submissions_count }}</a>
                            @if ($assignment->pending_count)<x-ui.counter color="primary" class="ms-1">{{ $assignment->pending_count }}</x-ui.counter>@endif
                        </td>
                        <td class="text-end"><x-ui.button :href="route('studio.assignments.edit', $assignment)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $assignments->links() }}
</x-layouts.app>
