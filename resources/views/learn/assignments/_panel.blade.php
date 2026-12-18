@php use App\Enums\AssignmentType; @endphp
<x-ui.card :title="$assignment->title" :description="__('Assignment').' · '.$assignment->type->label()">
    <x-slot:actions>
        @if ($submission)<x-ui.chip :color="$submission->status->color()">{{ $submission->status->label() }}</x-ui.chip>@endif
    </x-slot:actions>
    <div class="flex flex-col gap-4">
        <div class="prose-lms">{!! $assignment->question_html !!}</div>

        @if ($assignment->due_at || $assignment->schedule_end)
            <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-caption-1-medium text-text-tertiary">
                @if ($assignment->due_at)
                    <span @class(['text-status-orange-text' => $assignment->isPastDue() && ! $submission])><i class="ri-time-line"></i> {{ __('Due: :date', ['date' => $assignment->due_at->translatedFormat('d M Y H:i')]) }}</span>
                @endif
                @if ($assignment->schedule_end)
                    <span><i class="ri-lock-line"></i> {{ __('Closes: :date', ['date' => $assignment->schedule_end->translatedFormat('d M Y H:i')]) }}</span>
                @endif
            </p>
        @endif
        @if (! $submission && $assignment->isPastDue() && $assignment->isOpen())
            <x-ui.notification type="info">{{ __('The due date has passed. You can still submit, but your work will be marked late.') }}</x-ui.notification>
        @endif

        @if ($submission)
            <div class="rounded-2lg bg-background-secondary-default p-3 text-body-regular">
                <p class="mb-1 flex flex-wrap items-center gap-1 text-body-medium text-text-primary">{{ __('Your submission') }} <span class="text-caption-1-regular text-text-tertiary">· {{ ($submission->submitted_at ?? $submission->updated_at)->diffForHumans() }}</span>@if ($submission->isLate())<x-ui.chip color="orange">{{ __('Late') }}</x-ui.chip>@endif</p>
                @if ($submission->answer)<div class="prose-lms">{!! $submission->answer_html !!}</div>@endif
                @if ($submission->url)<a href="{{ $submission->url }}" target="_blank" rel="noopener nofollow" class="text-accent-600 hover:underline break-all">{{ $submission->url }}</a>@endif
                @if ($submission->attachment_path)<a href="{{ route('assignments.file', $submission) }}" class="inline-flex items-center gap-1 text-accent-600 hover:underline"><i class="ri-attachment-2"></i>{{ $submission->attachment_name }}</a>@endif
                @if ($submission->comments)
                    <div class="mt-3 border-t border-separator-border pt-3">
                        <p class="text-body-medium text-text-primary">{{ __('Feedback from :name', ['name' => $submission->evaluator?->name ?? __('Instructor')]) }}</p>
                        <p class="text-text-secondary">{{ $submission->comments }}</p>
                    </div>
                @endif
            </div>
            @if ($assignment->show_answer && $assignment->answer && in_array($submission->status->value, ['pass', 'fail', 'not_applicable']))
                <div class="rounded-2lg border border-border-button-default p-3">
                    <p class="mb-1 text-body-medium text-text-primary">{{ __('Model answer') }}</p>
                    <div class="prose-lms">{!! $assignment->answer_html !!}</div>
                </div>
            @endif
        @endif

        @if ((! $submission || $submission->status->value === 'not_graded' || $submission->status->value === 'not_applicable') && $assignment->isOpen())
            <form data-unsaved method="POST" action="{{ route('assignments.submit', $assignment) }}" enctype="multipart/form-data" class="flex flex-col gap-3">
                @csrf
                @if (! empty($lessonId))<input type="hidden" name="lesson_id" value="{{ $lessonId }}">@endif
                @if ($assignment->type === AssignmentType::Text)
                    <x-ui.textarea name="answer" :label="__('Your answer')" rows="8" :value="$submission?->answer" markdown />
                @elseif ($assignment->type === AssignmentType::Url)
                    <x-ui.input name="url" type="url" :label="__('Link')" placeholder="https://" :value="$submission?->url" required />
                @else
                    <x-ui.field :label="__('Upload file')" name="file" :hint="__('Allowed: :types (max 20 MB)', ['types' => implode(', ', $assignment->acceptedExtensions())])">
                        <input type="file" name="file" accept="{{ collect($assignment->acceptedExtensions())->map(fn ($e) => '.'.$e)->implode(',') }}" class="block w-full text-body-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary hover:file:bg-background-tertiary-hover">
                    </x-ui.field>
                @endif
                <div><x-ui.button icon="ri-upload-2-line">{{ $submission ? __('Update submission') : __('Submit') }}</x-ui.button></div>
            </form>
        @elseif (! $assignment->isOpen() && ! $submission)
            <x-ui.notification type="info">{{ __('This assignment is not accepting submissions.') }}</x-ui.notification>
        @endif
    </div>
</x-ui.card>
