<x-layouts.app :title="__('Manage Batches')">
    <x-ui.page-header :title="__('Manage Batches')">
        <x-slot:actions><x-ui.button :href="route('studio.batches.create')" icon="ri-add-line">{{ __('New batch') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="border-b border-separator-border p-3"><x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" /></form>
        @if ($batches->isEmpty())
            <x-ui.empty filterable icon="ri-calendar-schedule-line" :title="__('No batches yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Batch') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Courses') }}</th><th>{{ __('Students') }}</th><th>{{ __('Status') }}</th><th></th></x-slot:head>
                @foreach ($batches as $batch)
                    <tr>
                        <td><a href="{{ route('studio.batches.show', $batch) }}" class="text-body-semibold text-text-primary hover:underline">{{ $batch->title }}</a><div class="text-caption-1-regular text-text-tertiary">{{ $batch->medium->label() }}</div></td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $batch->start_date->translatedFormat('d M') }} – {{ $batch->end_date->translatedFormat('d M Y') }}</td>
                        <td class="tabular-nums">{{ $batch->courses_count }}</td>
                        <td class="tabular-nums">{{ $batch->enrollments_count }}{{ $batch->seat_count ? ' / '.$batch->seat_count : '' }}</td>
                        <td>
                            @if (! $batch->published)<x-ui.chip>{{ __('Draft') }}</x-ui.chip>
                            @elseif ($batch->end_date->lt(today()))<x-ui.chip color="neutral">{{ __('Ended') }}</x-ui.chip>
                            @elseif ($batch->start_date->lte(today()))<x-ui.chip color="green">{{ __('Ongoing') }}</x-ui.chip>
                            @else<x-ui.chip color="blue">{{ __('Upcoming') }}</x-ui.chip>@endif
                        </td>
                        <td class="text-end"><x-ui.button :href="route('studio.batches.edit', $batch)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $batches->links() }}
</x-layouts.app>
