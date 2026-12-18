<x-layouts.app :title="$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'reports'])

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-ui.stat-card :label="__('Students')" :value="$summary['students']" icon="ri-user-line" />
        <x-ui.stat-card :label="__('Completion rate')" :value="'%'.$summary['completion_rate']" icon="ri-checkbox-circle-line" :hint="trans_choice(':count completed|:count completed', $summary['completed'])" />
        <x-ui.stat-card :label="__('Average time to complete')" :value="$completionTime['average_days'] === null ? '—' : trans_choice(':count day|:count days', $completionTime['average_days'])" icon="ri-timer-line" :hint="__('From enrolment to completion')" />
        <x-ui.stat-card :label="__('Inactive learners')" :value="$inactive->total()" icon="ri-zzz-line" :hint="trans_choice('No activity for :count day|No activity for :count days', $days)" />
    </div>

    <form id="inactive-filter" method="GET"></form>
    <x-ui.card :title="__('Inactive learners')" :description="__('Enrolled learners who have not completed the course and have had no activity for the chosen period.')" :padding="false" class="mt-5">
        @error('enrollments')<x-ui.notification type="error" class="m-3">{{ $message }}</x-ui.notification>@enderror
        <form method="POST" action="{{ route('studio.courses.reports.remind', $course) }}" x-data="{ selected: 0, count() { this.selected = $el.querySelectorAll('input[name^=enrollments]:checked').length } }" @change="count()">
            @csrf
            <div class="flex flex-wrap items-center gap-2 border-b border-separator-border px-4 py-2.5">
                @if ($inactive->isNotEmpty())
                    <x-ui.checkbox :label="__('Select all')" @change="$root.querySelectorAll('input[name^=enrollments]:not(:disabled)').forEach(c => c.checked = $event.target.checked)" />
                @endif
                <div class="ms-auto flex flex-wrap items-center gap-2">
                    <div class="w-28"><x-ui.select name="days" form="inactive-filter" size="small" :value="$days" :options="collect(\App\Http\Controllers\Studio\CourseReportController::INACTIVE_DAYS)->mapWithKeys(fn ($d) => [$d => trans_choice(':count day|:count days', $d)])->all()" aria-label="{{ __('No activity for') }}" x-on:change="$el.form.submit()" /></div>
                    <x-ui.button :href="route('studio.courses.reports.inactive', [$course, 'days' => $days])" size="small" variant="secondary" icon="ri-file-excel-2-line">{{ __('Export') }}</x-ui.button>
                    @if ($inactive->isNotEmpty())
                        <x-ui.button size="small" icon="ri-alarm-line" x-bind:disabled="! selected">{{ __('Send reminder') }}</x-ui.button>
                    @endif
                </div>
            </div>
            @if ($inactive->isEmpty())
                <x-ui.empty icon="ri-user-smile-line" :title="__('No inactive learners')" :description="__('Every learner has been active in this period or has completed the course.')" />
            @else
                <x-ui.table>
                    <x-slot:head><th class="w-8"></th><th>{{ __('Student') }}</th><th>{{ __('Progress') }}</th><th>{{ __('Last activity') }}</th><th>{{ __('Enrolled') }}</th><th>{{ __('Current lesson') }}</th></x-slot:head>
                    @foreach ($inactive as $row)
                        @php $e = $row['enrollment']; $recent = $e->reminded_at?->gt($remindAfter); @endphp
                        <tr>
                            <td><x-ui.checkbox name="enrollments[]" :value="$e->id" :disabled="$recent" aria-label="{{ $e->user->name }}" /></td>
                            <td>
                                <div class="text-body-medium text-text-primary">{{ $e->user->name }}</div>
                                <div class="text-caption-1-regular text-text-tertiary">{{ $e->user->email }}</div>
                                @if ($e->reminded_at)<div class="mt-0.5"><x-ui.chip :color="$recent ? 'yellow' : 'neutral'" icon="ri-alarm-line">{{ __('Reminded :time', ['time' => $e->reminded_at->diffForHumans()]) }}</x-ui.chip></div>@endif
                            </td>
                            <td class="w-36"><x-ui.progress :value="$e->progress" size="sm" show-value /></td>
                            <td class="whitespace-nowrap text-text-secondary">{{ $row['last_activity'] ? $row['last_activity']->diffForHumans() : __('Never') }}</td>
                            <td class="whitespace-nowrap text-text-secondary">{{ $e->created_at->translatedFormat('d M Y') }}</td>
                            <td class="max-w-48 truncate text-text-secondary">{{ $e->currentLesson?->title ?? '—' }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <p class="border-t border-separator-border px-4 py-2.5 text-caption-1-regular text-text-tertiary">{{ __('One reminder per learner every :days days. It is sent as a notification and by email.', ['days' => \App\Http\Controllers\Studio\CourseReportController::REMINDER_DAYS]) }}</p>
            @endif
        </form>
    </x-ui.card>
    {{ $inactive->links() }}

    <x-ui.card :title="__('Drop-off by lesson')" :description="__('How many learners reached and completed each lesson. Drop-off is the share of learners who reached the previous step but not this lesson.')" class="mt-5">
        @if ($dropOff['lessons']->isEmpty())
            <x-ui.empty icon="ri-book-open-line" :title="__('No lessons yet')" />
        @else
            <div class="mb-4 flex flex-wrap items-center gap-4 text-caption-1-medium text-text-secondary">
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-accent-500/25"></span>{{ __('Reached') }}</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-accent-500"></span>{{ __('Completed') }}</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-status-rose-text"></span>{{ __('Biggest drop-offs') }}</span>
                <span class="ms-auto tabular-nums">{{ trans_choice(':count enrolled|:count enrolled', $dropOff['enrolled']) }}</span>
            </div>
            <ol class="flex flex-col gap-3">
                @foreach ($dropOff['lessons'] as $row)
                    @php $base = max(1, $dropOff['enrolled']); @endphp
                    <li @class(['rounded-xl px-3 py-2', 'bg-status-rose-background' => $row['top']])>
                        <div class="flex items-baseline justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-caption-1-regular text-text-tertiary">{{ $row['lesson']->chapter->title }}</span>
                                <div class="truncate text-body-medium text-text-primary">{{ $loop->iteration }}. {{ $row['lesson']->title }}</div>
                            </div>
                            <div class="flex shrink-0 items-center gap-3 text-caption-1-medium tabular-nums text-text-secondary">
                                <span title="{{ __('Reached') }}"><i class="ri-login-circle-line" aria-hidden="true"></i> {{ $row['reached'] }}</span>
                                <span title="{{ __('Completed') }}"><i class="ri-checkbox-circle-line" aria-hidden="true"></i> {{ $row['completed'] }}</span>
                                <x-ui.chip :color="$row['top'] ? 'red' : 'neutral'" :icon="$row['drop_off'] > 0 ? 'ri-arrow-down-line' : null">%{{ $row['drop_off'] }}</x-ui.chip>
                            </div>
                        </div>
                        <div class="relative mt-1.5 h-2 w-full overflow-hidden rounded-full bg-border-button-default" role="img" aria-label="{{ __(':reached reached, :completed completed', ['reached' => $row['reached'], 'completed' => $row['completed']]) }}">
                            <span class="absolute inset-y-0 start-0 rounded-full bg-accent-500/25" style="width: {{ round($row['reached'] / $base * 100, 1) }}%"></span>
                            <span class="absolute inset-y-0 start-0 rounded-full {{ $row['top'] ? 'bg-status-rose-text' : 'bg-accent-500' }}" style="width: {{ round(min($row['completed'], $base) / $base * 100, 1) }}%"></span>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-ui.card>

    <div class="mt-5 flex flex-wrap justify-end gap-2">
        <x-ui.button :href="route('studio.courses.report.excel', $course)" variant="secondary" icon="ri-file-chart-line">{{ __('Course report (Excel)') }}</x-ui.button>
        <x-ui.button :href="route('studio.courses.report.pdf', $course)" variant="secondary" icon="ri-file-pdf-2-line">{{ __('Course report (PDF)') }}</x-ui.button>
    </div>
</x-layouts.app>
