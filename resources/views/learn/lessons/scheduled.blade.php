{{-- Shown instead of a drip-released lesson until it opens. --}}
<x-layouts.app :title="$lesson->title.' · '.$course->title">
    <x-ui.breadcrumb :items="[$course->title => route('courses.show', $course), $lesson->title => null]" class="mb-4" />
    <x-ui.card>
        <x-ui.empty icon="ri-time-line" :title="__('This lesson is not available yet')"
                    :description="__(':lesson opens on :date.', ['lesson' => $lesson->title, 'date' => $opensAt->translatedFormat('d F Y, H:i')])">
            <x-ui.button :href="route('courses.show', $course)" variant="secondary" icon="ri-arrow-left-line">{{ __('Back to course') }}</x-ui.button>
        </x-ui.empty>
        <p class="pb-6 text-center text-caption-1-medium text-text-tertiary"><x-release-label :at="$opensAt" /></p>
    </x-ui.card>
</x-layouts.app>
