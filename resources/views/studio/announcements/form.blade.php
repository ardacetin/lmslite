<x-layouts.app :title="($announcement->exists ? __('Edit announcement') : __('New announcement')).' · '.$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'announcements'])
    <form data-unsaved method="POST" action="{{ $announcement->exists ? route('studio.announcements.update', $announcement) : route('studio.courses.announcements.store', $course) }}" class="mt-6 flex flex-col gap-5">
        @csrf
        @if ($announcement->exists) @method('PUT') @endif
        <x-ui.card :title="$announcement->exists ? __('Edit announcement') : __('New announcement')">
            <div class="flex flex-col gap-4">
                <x-ui.input name="title" :label="__('Title')" :value="$announcement->title" required maxlength="200" />
                <x-ui.textarea name="body" :label="__('Message')" rows="12" :value="$announcement->body" rich :placeholder="__('Write the announcement…')" />
                @unless ($announcement->exists)
                    @if (setting('mail_enabled'))
                        <x-ui.checkbox name="send_email" :checked="true" :label="__('Also send by email')" :description="__('Enrolled learners who unsubscribed from emails are skipped.')" />
                    @else
                        <x-ui.hint>{{ __('Learners get an in-app notification. Email sending is off, so no email is sent.') }}</x-ui.hint>
                    @endif
                @endunless
            </div>
        </x-ui.card>
        <x-ui.form-actions>
            <x-ui.button :href="route('studio.courses.announcements.index', $course)" variant="ghost">{{ __('Cancel') }}</x-ui.button>
            <x-ui.button :icon="$announcement->exists ? 'ri-save-line' : 'ri-send-plane-line'">{{ $announcement->exists ? __('Save') : __('Post announcement') }}</x-ui.button>
        </x-ui.form-actions>
    </form>
</x-layouts.app>
