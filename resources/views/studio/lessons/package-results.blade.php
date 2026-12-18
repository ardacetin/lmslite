<x-layouts.app :title="__('Results').' · '.$lesson->title">
    <x-ui.page-header :title="__('Results')" :description="$lesson->title.' · '.$package->typeLabel()">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Manage Courses') => route('studio.courses.index'), $course->title => route('studio.courses.curriculum', $course), $lesson->title => route('studio.lessons.edit', $lesson), __('Results') => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            <x-ui.button :href="route('studio.lessons.edit', $lesson)" variant="secondary" icon="ri-arrow-left-line">{{ __('Back to lesson') }}</x-ui.button>
            @if ($attempts->total())
                <x-ui.button :href="route('studio.lessons.package-results.export', array_filter([$lesson, 'q' => $search]))" icon="ri-file-excel-2-line">{{ __('Export to Excel') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat-card :label="__('Learners')" :value="(int) $summary->total" icon="ri-group-line" />
        <x-ui.stat-card :label="__('Completed')" :value="(int) $summary->finished" icon="ri-checkbox-circle-line" />
        <x-ui.stat-card :label="__('Average score')" :value="$summary->average !== null ? round($summary->average).'%' : '—'" icon="ri-percent-line" />
    </div>

    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="border-b border-separator-border p-3">
            <x-ui.input name="q" size="small" icon="ri-search-line" :value="$search" :placeholder="__('Search learner…')" class="sm:w-64" />
        </form>
        @if ($attempts->isEmpty())
            <x-ui.empty :filterable="$search !== ''" icon="ri-bar-chart-box-line" :title="__('No results yet')" :description="__('Results appear here once learners open the content.')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Learner') }}</th><th>{{ __('Status') }}</th><th>{{ __('Score') }}</th><th>{{ __('Time spent') }}</th><th>{{ __('Last activity') }}</th><th></th></x-slot:head>
                @foreach ($attempts as $attempt)
                    <tr>
                        <td>
                            <div class="flex items-center gap-2"><x-ui.avatar :user="$attempt->user" size="sm" />
                                <span class="flex flex-col"><span>{{ $attempt->user->name }}</span><span class="text-caption-1-regular text-text-tertiary">{{ $attempt->user->email }}</span></span>
                            </div>
                        </td>
                        <td><x-ui.chip :color="$attempt->statusColor()">{{ $attempt->statusLabel() }}</x-ui.chip></td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $attempt->score !== null ? round($attempt->score).'%' : '—' }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $attempt->timeSpent() }}</td>
                        <td class="whitespace-nowrap text-text-secondary" title="{{ $attempt->updated_at->translatedFormat('d M Y H:i') }}">{{ $attempt->updated_at->diffForHumans() }}</td>
                        <td class="text-end">
                            <x-ui.confirm-form :action="route('studio.lessons.package-results.reset', [$lesson, $attempt])" method="DELETE" :confirm="__('Reset this learner\'s result? Their saved progress in the content is deleted.')">
                                <x-ui.button variant="ghost" size="small" icon="ri-restart-line" icon-only>{{ __('Reset') }}</x-ui.button>
                            </x-ui.confirm-form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $attempts->links() }}
</x-layouts.app>
