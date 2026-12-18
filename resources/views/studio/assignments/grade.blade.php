<x-layouts.app :title="__('Grade submission')" width="max-w-3xl">
    <x-ui.page-header :title="$submission->user->name" :description="$submission->assignment->title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Assignments') => route('studio.assignments.index'), __('Submissions') => route('studio.assignment-submissions.index', ['assignment' => $submission->assignment_id]), __('Grade') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    <div class="mt-6 flex flex-col gap-5">
        <x-ui.card :title="__('Instructions')"><div class="prose-lms">{!! $submission->assignment->question_html !!}</div></x-ui.card>
        <x-ui.card :title="__('Submission')" :description="($submission->submitted_at ?? $submission->updated_at)->translatedFormat('d M Y H:i')">
            @if ($submission->isLate())
                <x-slot:actions><x-ui.chip color="orange" icon="ri-time-line">{{ __('Late') }}</x-ui.chip></x-slot:actions>
            @endif
            @if ($submission->answer)<div class="prose-lms">{!! $submission->answer_html !!}</div>@endif
            @if ($submission->url)<a href="{{ $submission->url }}" target="_blank" rel="noopener nofollow" class="break-all text-accent-600 hover:underline">{{ $submission->url }}</a>@endif
            @if ($submission->attachment_path)
                <x-ui.button :href="route('assignments.file', $submission)" variant="secondary" icon="ri-download-2-line">{{ $submission->attachment_name }}</x-ui.button>
            @endif
        </x-ui.card>
        <form method="POST" action="{{ route('studio.assignment-submissions.update', $submission) }}">
            @csrf @method('PUT')
            <x-ui.card :title="__('Grade')">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap gap-4">
                        @foreach (\App\Enums\AssignmentStatus::cases() as $status)
                            <x-ui.radio name="status" :value="$status->value" :checked="$submission->status === $status" :label="$status->label()" />
                        @endforeach
                    </div>
                    <x-ui.textarea name="comments" :label="__('Feedback')" rows="4" :value="$submission->comments" />
                </div>
                <x-slot:footer><x-ui.button icon="ri-check-line">{{ __('Save grade') }}</x-ui.button></x-slot:footer>
            </x-ui.card>
        </form>
    </div>
</x-layouts.app>
