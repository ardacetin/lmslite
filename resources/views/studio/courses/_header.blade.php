{{-- Course editor header + tabs. Expects $course and $active. --}}
<x-ui.page-header :title="$course->exists ? $course->title : __('New course')">
    <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Manage Courses') => route('studio.courses.index'), ($course->exists ? $course->title : __('New course')) => null]" /></x-slot:breadcrumb>
    @if ($course->exists)
        <x-slot:actions>
            @if ($course->published)
                <x-ui.chip color="green" size="subtle" icon="ri-checkbox-circle-line">{{ __('Published') }}</x-ui.chip>
            @else
                <x-ui.chip :color="$course->status->color()" size="subtle">{{ $course->status->label() }}</x-ui.chip>
            @endif
            <x-ui.button :href="route('courses.show', $course)" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('Student view') }}</x-ui.button>
            @can('publish', $course)
                @if ($course->published)
                    <x-ui.confirm-form :action="route('studio.courses.unpublish', $course)" :confirm="__('Unpublish this course?')"><x-ui.button variant="secondary" icon="ri-eye-off-line">{{ __('Unpublish') }}</x-ui.button></x-ui.confirm-form>
                @else
                    <x-ui.confirm-form :action="route('studio.courses.publish', $course)"><x-ui.button icon="ri-upload-cloud-2-line">{{ __('Publish') }}</x-ui.button></x-ui.confirm-form>
                @endif
            @else
                @if (! $course->published && $course->status !== \App\Enums\CourseStatus::UnderReview)
                    <x-ui.confirm-form :action="route('studio.courses.submit-review', $course)"><x-ui.button icon="ri-send-plane-line">{{ __('Submit for review') }}</x-ui.button></x-ui.confirm-form>
                @endif
            @endcan
        </x-slot:actions>
    @endif
</x-ui.page-header>
@if ($course->exists)
    <x-ui.tabs class="mt-5" :items="[
        ['label' => __('Details'), 'href' => route('studio.courses.edit', $course), 'active' => $active === 'details'],
        ['label' => __('Curriculum'), 'href' => route('studio.courses.curriculum', $course), 'active' => $active === 'curriculum'],
        ['label' => __('Settings'), 'href' => route('studio.courses.settings', $course), 'active' => $active === 'settings'],
        ['label' => __('Students'), 'href' => route('studio.courses.students', $course), 'active' => $active === 'students', 'count' => $course->enrollments_count],
        ['label' => __('Announcements'), 'href' => route('studio.courses.announcements.index', $course), 'active' => $active === 'announcements'],
        ['label' => __('Q&A'), 'href' => route('studio.courses.questions', $course), 'active' => $active === 'questions',
            'count' => ($unanswered = $course->lessonQuestions()->unanswered()->count()) ? $unanswered : null],
        ['label' => __('Reports'), 'href' => route('studio.courses.reports', $course), 'active' => $active === 'reports'],
    ]" />
@endif
