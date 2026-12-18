<x-layouts.app :title="$lesson->exists ? $lesson->title : __('New lesson')" width="max-w-5xl">
    <x-ui.page-header :title="$lesson->exists ? $lesson->title : __('New lesson')" :description="$chapter->title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Manage Courses') => route('studio.courses.index'), $course->title => route('studio.courses.curriculum', $course), ($lesson->exists ? $lesson->title : __('New lesson')) => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($lesson->exists)<x-ui.button :href="route('lessons.show', [$course, $lesson])" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('Student view') }}</x-ui.button>@endif
        </x-slot:actions>
    </x-ui.page-header>

    <form data-unsaved method="POST" action="{{ $lesson->exists ? route('studio.lessons.update', $lesson) : route('studio.lessons.store', $chapter) }}" enctype="multipart/form-data" class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        @csrf
        @if ($lesson->exists) @method('PUT') @endif
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$lesson->title" required />
                    <x-ui.input name="video_url" type="url" :label="__('Video URL')" :value="$lesson->video_url" :hint="__('YouTube, Vimeo or a direct .mp4 link.')" />
                    <x-ui.textarea name="body" :label="__('Content')" rows="16" :value="$lesson->body" markdown data-min-height="360px" />
                </div>
            </x-ui.card>
            <x-ui.card :title="__('Interactive content')" :description="__('A SCORM (1.2 or 2004) or H5P package shown to learners in this lesson.')">
                @php $package = $lesson->package; @endphp
                <div class="flex flex-col gap-4">
                    @if ($package)
                        <div class="flex flex-wrap items-center gap-3 rounded-xl border border-border-button-default p-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-file-upload-icon-background text-file-upload-icon-foreground"><i class="{{ $package->isH5p() ? 'ri-puzzle-line' : 'ri-stack-line' }} text-[20px]" aria-hidden="true"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2"><span class="truncate text-body-medium text-text-primary">{{ $package->title ?: $package->original_name }}</span><x-ui.chip color="purple">{{ $package->typeLabel() }}</x-ui.chip></p>
                                <p class="text-caption-1-regular text-text-tertiary">{{ $package->original_name }} · {{ \Illuminate\Support\Number::fileSize($package->size, 1) }} · {{ trans_choice(':count file|:count files', $package->file_count, ['count' => $package->file_count]) }} · {{ $package->created_at->diffForHumans() }}</p>
                            </div>
                            <x-ui.button :href="route('studio.lessons.package-results', $lesson)" variant="secondary" size="small" icon="ri-bar-chart-box-line">{{ __('Results') }}</x-ui.button>
                        </div>
                        <x-ui.checkbox name="remove_package" :label="__('Remove the package (learner results are deleted too)')" />
                    @endif
                    @if ($canUploadPackage)
                        <x-ui.field :label="$package ? __('Replace package') : __('Upload package')" name="package"
                                    :hint="__('A .zip (SCORM) or .h5p file, up to :size. Replacing the package resets learner results.', ['size' => \Illuminate\Support\Number::fileSize($packageLimit)])">
                            <input type="file" name="package" accept=".zip,.h5p" data-no-preview data-max-bytes="{{ $packageLimit }}" data-max-message="{{ __('This file is larger than :size.', ['size' => \Illuminate\Support\Number::fileSize($packageLimit)]) }}"
                                   class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                        </x-ui.field>
                    @elseif (! $package)
                        <x-ui.notification type="info">{{ __('Packages run their own code on this site, so only instructors, moderators and administrators can upload them.') }}</x-ui.notification>
                    @endif
                    @if ($package || $canUploadPackage)
                        <x-ui.switch name="package_auto_complete" :checked="$package?->auto_complete ?? true" :label="__('Complete the lesson automatically')"
                                     :description="__('The lesson is marked complete when the package reports it as completed or passed.')" />
                    @endif
                </div>
            </x-ui.card>
            <x-ui.card :title="__('Instructor notes')" :description="__('Only visible to instructors.')">
                <x-ui.textarea name="instructor_notes" rows="4" :value="$lesson->instructor_notes" />
            </x-ui.card>
        </div>
        <div class="flex flex-col gap-5 lg:self-start" data-sticky>
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.switch name="include_in_preview" :checked="$lesson->include_in_preview" :label="__('Free preview')" :description="__('Visible without enrolling.')" />
                    @php $inherited = $chapter->releaseSummary() ? __('Uses the chapter setting: :rule.', ['rule' => $chapter->releaseSummary()]) : null; @endphp
                    @include('studio.partials.release-fields', ['model' => $lesson, 'idPrefix' => 'lesson_', 'inherited' => $inherited])
                    <x-ui.hint>{{ __('Free preview lessons are always available, whatever the release setting.') }}</x-ui.hint>
                    <x-ui.select name="quiz_id" :label="__('Quiz')" :options="$quizzes" :value="$lesson->quiz_id" :placeholder="__('None')" />
                    <x-ui.select name="assignment_id" :label="__('Assignment')" :options="$assignments" :value="$lesson->assignment_id" :placeholder="__('None')" />
                    <x-ui.field :label="__('Attachment')" name="attachment" :hint="__('PDF, slides or any resource (max 50 MB).')">
                        @if ($lesson->attachment_path)
                            <a href="{{ $lesson->attachment_url }}" target="_blank" class="flex items-center gap-1 text-body-medium text-accent-600 hover:underline"><i class="ri-attachment-2"></i>{{ $lesson->attachment_name }}</a>
                            <x-ui.checkbox name="remove_attachment" :label="__('Remove')" />
                        @endif
                        <input type="file" name="attachment" class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                    <p class="text-caption-1-regular text-text-tertiary">
                        <a href="{{ route('studio.quizzes.create', ['course_id' => $course->id]) }}" class="text-accent-600 hover:underline" target="_blank">{{ __('New quiz') }}</a> ·
                        <a href="{{ route('studio.assignments.create', ['course_id' => $course->id]) }}" class="text-accent-600 hover:underline" target="_blank">{{ __('New assignment') }}</a>
                    </p>
                </div>
                <x-slot:footer>
                    @if ($lesson->exists)
                        <button type="submit" form="delete-lesson" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>
                    @endif
                    <x-ui.button icon="ri-save-line">{{ $lesson->exists ? __('Save') : __('Create lesson') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </form>
    @if ($lesson->exists)
        <form id="delete-lesson" method="POST" action="{{ route('studio.lessons.destroy', $lesson) }}" onsubmit="return confirm(@js(__('Delete this lesson?')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
