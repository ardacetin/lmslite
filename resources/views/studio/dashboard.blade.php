<x-layouts.app :title="__('Statistics')">
    <x-ui.page-header :title="__('Statistics')" :description="__('An overview of your learning platform.')" />

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
        <x-ui.stat-card :label="__('Users')" :value="number_format($stats['users'])" icon="ri-user-line" />
        <x-ui.stat-card :label="__('Published courses')" :value="number_format($stats['courses'])" icon="ri-book-open-line" />
        <x-ui.stat-card :label="__('Enrollments')" :value="number_format($stats['enrollments'])" icon="ri-user-add-line" />
        <x-ui.stat-card :label="__('Completions')" :value="number_format($stats['completions'])" icon="ri-checkbox-circle-line" />
        <x-ui.stat-card :label="__('Certificates')" :value="number_format($stats['certificates'])" icon="ri-award-line" />
        <x-ui.stat-card :label="__('Active batches')" :value="number_format($stats['batches'])" icon="ri-group-line" />
    </div>

    @if (array_sum($pending))
        <div class="mt-4 flex flex-wrap gap-2">
            @if ($pending['review'])<x-ui.button :href="route('studio.courses.index', ['status' => 'under_review'])" variant="secondary" size="small" icon="ri-inbox-archive-line">{{ trans_choice(':count course to review|:count courses to review', $pending['review']) }}</x-ui.button>@endif
            @if ($pending['assignments'])<x-ui.button :href="route('studio.assignment-submissions.index')" variant="secondary" size="small" icon="ri-draft-line">{{ trans_choice(':count assignment to grade|:count assignments to grade', $pending['assignments']) }}</x-ui.button>@endif
            @if ($pending['quizzes'])<x-ui.button :href="route('studio.quizzes.index')" variant="secondary" size="small" icon="ri-file-list-3-line">{{ trans_choice(':count quiz answer to review|:count quiz answers to review', $pending['quizzes']) }}</x-ui.button>@endif
        </div>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_340px]">
        <x-ui.card :title="__('Last 30 days')">
            <div x-data="chart({
                chart: { type: 'area', height: 280 },
                series: [{ name: @js(__('Enrollments')), data: @js($chart['enrollments']) }, { name: @js(__('Sign ups')), data: @js($chart['signups']) }],
                xaxis: { categories: @js($chart['labels']), tickAmount: 6, labels: { rotate: 0 } },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.02 } },
                legend: { position: 'top', horizontalAlign: 'right' },
                yaxis: { labels: { formatter: (v) => Math.round(v) } },
            })"></div>
        </x-ui.card>
        <x-ui.card :title="__('New users')" :padding="false">
            <div class="divide-y divide-separator-border">
                @foreach ($recentUsers as $u)
                    <a href="{{ route('profile.show', $u) }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-background-secondary-hover"><x-ui.avatar :user="$u" size="sm" /><span class="min-w-0 flex-1 truncate text-body-medium text-text-primary">{{ $u->name }}</span><span class="text-caption-1-regular text-text-tertiary">{{ $u->created_at->diffForHumans() }}</span></a>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    <x-ui.card :title="__('Top courses')" :padding="false" class="mt-5">
        @if ($topCourses->isEmpty())
            <x-ui.empty icon="ri-book-open-line" :title="__('No published courses yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Course') }}</th><th>{{ __('Enrollments') }}</th><th>{{ __('Completion rate') }}</th></x-slot:head>
                @foreach ($topCourses as $row)
                    <tr>
                        <td><a href="{{ route('studio.courses.students', $row['course']) }}" class="text-body-medium text-text-primary hover:underline">{{ $row['course']->title }}</a></td>
                        <td class="tabular-nums">{{ $row['course']->enrollments_count }}</td>
                        <td class="w-56"><x-ui.progress :value="$row['rate']" size="sm" show-value /></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.app>
