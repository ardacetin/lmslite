<x-layouts.app :title="__('Announcements').' · '.$course->title" width="max-w-3xl" noindex>
    <x-ui.page-header :title="__('Announcements')" :description="$course->title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Courses') => route('courses.index'), $course->title => route('courses.show', $course), __('Announcements') => null]" /></x-slot:breadcrumb>
        @can('update', $course)
            <x-slot:actions><x-ui.button :href="route('studio.courses.announcements.create', $course)" icon="ri-add-line">{{ __('New announcement') }}</x-ui.button></x-slot:actions>
        @endcan
    </x-ui.page-header>
    <div class="mt-6 flex flex-col gap-4">
        @forelse ($announcements as $announcement)
            <x-ui.card id="announcement-{{ $announcement->id }}" class="scroll-mt-24">
                <div class="flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-title-3-semibold text-text-primary">{{ $announcement->title }}</h2>
                            <p class="mt-1 flex flex-wrap items-center gap-x-2 text-caption-1-regular text-text-tertiary">
                                @if ($announcement->author)<span>{{ $announcement->author->name }}</span><span aria-hidden="true">·</span>@endif
                                <time datetime="{{ $announcement->created_at->toIso8601String() }}">{{ $announcement->created_at->translatedFormat('d F Y H:i') }}</time>
                            </p>
                        </div>
                        @can('update', $course)
                            <x-ui.button :href="route('studio.announcements.edit', $announcement)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                        @endcan
                    </div>
                    <div class="prose-lms">{!! $announcement->body_html !!}</div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty icon="ri-megaphone-line" :title="__('No announcements yet')" :description="__('News from the course team will appear here.')" /></x-ui.card>
        @endforelse
    </div>
    <div class="mt-4">{{ $announcements->links() }}</div>
</x-layouts.app>
