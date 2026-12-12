<x-layouts.app :title="$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'students'])
    <div class="mt-6 grid grid-cols-3 gap-3">
        <x-ui.stat-card :label="__('Students')" :value="$stats['total']" icon="ri-user-line" />
        <x-ui.stat-card :label="__('Completed')" :value="$stats['completed']" icon="ri-checkbox-circle-line" />
        <x-ui.stat-card :label="__('Average progress')" :value="'%'.$stats['average']" icon="ri-line-chart-line" />
    </div>
    <x-ui.card :padding="false" class="mt-5">
        <div class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row sm:justify-between">
            <form method="GET"><x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search students…')" class="sm:w-64" /></form>
            <div class="flex flex-wrap gap-2">
            <x-ui.dropdown width="w-60">
                <x-slot:trigger><x-ui.button type="button" size="small" variant="secondary" icon="ri-download-2-line" iconRight="ri-arrow-down-s-line">{{ __('Export') }}</x-ui.button></x-slot:trigger>
                <x-ui.dropdown-item :href="route('studio.courses.students.export', $course)" icon="ri-file-excel-2-line">{{ __('Students (Excel)') }}</x-ui.dropdown-item>
                <x-ui.dropdown-item :href="route('studio.courses.report.excel', $course)" icon="ri-file-chart-line">{{ __('Course report (Excel)') }}</x-ui.dropdown-item>
                <x-ui.dropdown-item :href="route('studio.courses.report.pdf', $course)" icon="ri-file-pdf-2-line">{{ __('Course report (PDF)') }}</x-ui.dropdown-item>
            </x-ui.dropdown>
            <form method="POST" action="{{ route('studio.courses.students.store', $course) }}" class="flex gap-2">
                @csrf
                <x-ui.input name="email" type="email" size="small" :placeholder="__('Student email')" required class="sm:w-64" />
                <x-ui.button size="small" icon="ri-user-add-line">{{ __('Enroll') }}</x-ui.button>
            </form>
            </div>
        </div>
        @error('email')<x-ui.notification type="error" class="m-3">{{ $message }}</x-ui.notification>@enderror
        @if ($enrollments->isEmpty())
            <x-ui.empty filterable icon="ri-user-line" :title="__('No students yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Student') }}</th><th>{{ __('Progress') }}</th><th>{{ __('Current lesson') }}</th><th>{{ __('Enrolled') }}</th><th></th></x-slot:head>
                @foreach ($enrollments as $enrollment)
                    <tr>
                        <td><div class="flex items-center gap-2"><x-ui.avatar :user="$enrollment->user" size="sm" /><div><div class="text-body-medium text-text-primary">{{ $enrollment->user->name }}</div><div class="text-caption-1-regular text-text-tertiary">{{ $enrollment->user->email }}@if($enrollment->batch) · {{ $enrollment->batch->title }}@endif</div></div></div></td>
                        <td class="w-48"><x-ui.progress :value="$enrollment->progress" size="sm" show-value /></td>
                        <td class="max-w-48 truncate text-text-secondary">{{ $enrollment->currentLesson?->title ?? '—' }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $enrollment->created_at->translatedFormat('d M Y') }}</td>
                        <td class="text-end">
                            <x-ui.confirm-form :action="route('studio.courses.students.destroy', [$course, $enrollment->user])" method="DELETE" :confirm="__('Remove this student from the course?')">
                                <x-ui.button variant="ghost" size="small" icon="ri-user-unfollow-line" icon-only>{{ __('Remove') }}</x-ui.button>
                            </x-ui.confirm-form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $enrollments->links() }}
</x-layouts.app>
