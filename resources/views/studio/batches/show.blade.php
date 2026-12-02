<x-layouts.app :title="$batch->title" width="max-w-5xl">
    @include('studio.batches._header', ['active' => 'dashboard'])
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-ui.stat-card :label="__('Students')" :value="$batch->enrollments_count.($batch->seat_count ? ' / '.$batch->seat_count : '')" icon="ri-user-line" />
        <x-ui.stat-card :label="__('Courses')" :value="$batch->courses->count()" icon="ri-book-open-line" />
        <x-ui.stat-card :label="__('Live classes')" :value="$batch->live_classes_count" icon="ri-vidicon-line" />
        <x-ui.stat-card :label="__('Assessments')" :value="$batch->assessments_count" icon="ri-file-list-3-line" />
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-[1fr_320px]">
        <x-ui.card :title="__('Courses')" :padding="false">
            @if ($batch->courses->isEmpty())
                <x-ui.empty icon="ri-book-open-line" :title="__('No courses yet')" :description="__('Students are enrolled into every course of the batch.')" />
            @else
                <x-ui.table>
                    <x-slot:head><th>{{ __('Course') }}</th><th>{{ __('Avg. progress') }}</th><th>{{ __('Completed') }}</th><th></th></x-slot:head>
                    @foreach ($batch->courses as $course)
                        <tr>
                            <td class="text-body-medium">{{ $course->title }}</td>
                            <td class="w-40"><x-ui.progress :value="$progress[$course->id]['average'] ?? 0" size="sm" show-value /></td>
                            <td class="tabular-nums">{{ $progress[$course->id]['completed'] ?? 0 }}</td>
                            <td class="text-end">
                                <x-ui.confirm-form :action="route('studio.batches.courses.detach', [$batch, $course])" method="DELETE" :confirm="__('Remove this course from the batch?')">
                                    <x-ui.button variant="ghost" size="small" icon="ri-close-line" icon-only>{{ __('Remove') }}</x-ui.button>
                                </x-ui.confirm-form>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
            <x-slot:footer>
                <form method="POST" action="{{ route('studio.batches.courses.attach', $batch) }}" class="flex w-full gap-2">
                    @csrf
                    <div class="flex-1"><x-ui.select name="course_id" size="small" :options="$availableCourses" :placeholder="__('Select a course…')" required /></div>
                    <x-ui.button size="small" icon="ri-add-line">{{ __('Add course') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.card>

        <x-ui.card :title="__('Feedback')" :description="trans_choice(':count response|:count responses', $feedback['count'])">
            @if ($feedback['count'])
                <dl class="grid grid-cols-3 gap-2 text-center">
                    <div><dt class="text-caption-1-medium text-text-tertiary">{{ __('Content') }}</dt><dd class="text-headline-semibold">{{ $feedback['content'] }}</dd></div>
                    <div><dt class="text-caption-1-medium text-text-tertiary">{{ __('Instructors') }}</dt><dd class="text-headline-semibold">{{ $feedback['instructor'] }}</dd></div>
                    <div><dt class="text-caption-1-medium text-text-tertiary">{{ __('Value') }}</dt><dd class="text-headline-semibold">{{ $feedback['value'] }}</dd></div>
                </dl>
                <div class="mt-4 flex flex-col gap-3">
                    @foreach ($feedback['latest'] as $f)
                        @if ($f->feedback)<p class="text-body-2-regular text-text-secondary">“{{ $f->feedback }}” <span class="text-text-tertiary">— {{ $f->user->name }}</span></p>@endif
                    @endforeach
                </div>
            @else
                <p class="text-body-regular text-text-tertiary">{{ __('No feedback yet.') }}</p>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
