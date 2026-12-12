<x-layouts.app :title="__('Manage Courses')">
    <x-ui.page-header :title="__('Manage Courses')" :description="__('Create and organise your courses.')">
        <x-slot:actions><x-ui.button :href="route('studio.courses.create')" icon="ri-add-line">{{ __('New course') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if ($reviewCount)
        <x-ui.notification type="info" class="mt-4"><a href="{{ route('studio.courses.index', ['status' => 'under_review']) }}" class="underline">{{ trans_choice(':count course is waiting for review|:count courses are waiting for review', $reviewCount) }}</a></x-ui.notification>
    @endif

    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row">
            <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" />
            <div class="sm:w-48"><x-ui.select name="status" size="small" :value="request('status')" :placeholder="__('All statuses')" :options="['published' => __('Published'), 'draft' => __('Draft'), 'under_review' => __('Under Review')]" onchange="this.form.submit()" /></div>
        </form>
        @if ($courses->isEmpty())
            <x-ui.empty filterable icon="ri-book-shelf-line" :title="__('No courses yet')"><x-ui.button :href="route('studio.courses.create')" icon="ri-add-line">{{ __('New course') }}</x-ui.button></x-ui.empty>
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Course') }}</th><th>{{ __('Status') }}</th><th>{{ __('Lessons') }}</th><th>{{ __('Students') }}</th><th>{{ __('Updated') }}</th><th></th></x-slot:head>
                @foreach ($courses as $course)
                    <tr>
                        <td>
                            <a href="{{ route('studio.courses.edit', $course) }}" class="text-body-semibold text-text-primary hover:underline">{{ $course->title }}</a>
                            <div class="text-caption-1-regular text-text-tertiary">{{ $course->instructors->pluck('name')->join(', ') }}@if($course->category) · {{ $course->category->name }}@endif</div>
                        </td>
                        <td>@if ($course->published)<x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>@else<x-ui.chip :color="$course->status->color()">{{ $course->status->label() }}</x-ui.chip>@endif</td>
                        <td class="tabular-nums">{{ $course->lessons_count }}</td>
                        <td class="tabular-nums">{{ $course->enrollments_count }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $course->updated_at->diffForHumans() }}</td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="route('studio.courses.curriculum', $course)" variant="ghost" size="small" icon="ri-list-check-2" icon-only>{{ __('Curriculum') }}</x-ui.button>
                            <x-ui.button :href="route('studio.courses.edit', $course)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $courses->links() }}
</x-layouts.app>
