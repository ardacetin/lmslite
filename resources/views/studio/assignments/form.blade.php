<x-layouts.app :title="$assignment->exists ? $assignment->title : __('New assignment')" width="max-w-5xl">
    <x-ui.page-header :title="$assignment->exists ? $assignment->title : __('New assignment')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Assignments') => route('studio.assignments.index'), ($assignment->exists ? $assignment->title : __('New assignment')) => null]" /></x-slot:breadcrumb>
        @if ($assignment->exists)
            <x-slot:actions><x-ui.button :href="route('studio.assignment-submissions.index', ['assignment' => $assignment->id, 'status' => 'all'])" variant="secondary" icon="ri-inbox-line">{{ __('Submissions') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>
    <form data-unsaved method="POST" action="{{ $assignment->exists ? route('studio.assignments.update', $assignment) : route('studio.assignments.store') }}" class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        @csrf
        @if ($assignment->exists) @method('PUT') @endif
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$assignment->title" required />
                    <x-ui.textarea name="question" :label="__('Instructions')" rows="10" :value="$assignment->question" markdown />
                </div>
            </x-ui.card>
            <x-ui.card :title="__('Model answer')" :description="__('Optional. Can be shown to learners after grading.')">
                <x-ui.textarea name="answer" rows="5" :value="$assignment->answer" />
            </x-ui.card>
        </div>
        <x-ui.card data-sticky class="lg:self-start">
            <div class="flex flex-col gap-4">
                <x-ui.select name="type" :label="__('Submission type')" :options="\App\Enums\AssignmentType::options()" :value="$assignment->type" />
                <x-ui.select name="course_id" :label="__('Course')" :options="$courses" :value="$assignment->course_id" :placeholder="__('None')" />
                <x-ui.switch name="grade_assignment" :checked="$assignment->grade_assignment" :label="__('Graded')" :description="__('Submissions need pass/fail grading.')" />
                <x-ui.switch name="show_answer" :checked="$assignment->show_answer" :label="__('Show model answer')" />
                <x-ui.input name="schedule_start" type="datetime-local" :label="__('Opens at')" :value="$assignment->schedule_start?->format('Y-m-d\TH:i')" />
                <x-ui.input name="due_at" type="datetime-local" :label="__('Due at')" :hint="__('Work handed in later is still accepted and marked late.')" :value="$assignment->due_at?->format('Y-m-d\TH:i')" />
                <x-ui.input name="schedule_end" type="datetime-local" :label="__('Closes at')" :hint="__('No submissions are accepted after this time.')" :value="$assignment->schedule_end?->format('Y-m-d\TH:i')" />
            </div>
            <x-slot:footer>
                @if ($assignment->exists)<button type="submit" form="delete-assignment" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>@endif
                <x-ui.button icon="ri-save-line">{{ $assignment->exists ? __('Save') : __('Create assignment') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
    @if ($assignment->exists)
        <form id="delete-assignment" method="POST" action="{{ route('studio.assignments.destroy', $assignment) }}" onsubmit="return confirm(@js(__('Delete this assignment?')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
