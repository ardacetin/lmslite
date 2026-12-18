<x-layouts.app :title="__('Announcements').' · '.$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'announcements'])
    <x-ui.card :padding="false" class="mt-6">
        <div class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="ps-1 text-body-2-regular text-text-secondary">{{ __('Announcements are shown on the course page and sent to enrolled learners as notifications.') }}</p>
            <div class="flex gap-2">
                @if ($announcements->isNotEmpty())<x-ui.button :href="route('courses.announcements', $course)" variant="secondary" size="small" icon="ri-eye-line">{{ __('Student view') }}</x-ui.button>@endif
                <x-ui.button :href="route('studio.courses.announcements.create', $course)" size="small" icon="ri-add-line">{{ __('New announcement') }}</x-ui.button>
            </div>
        </div>
        @if ($announcements->isEmpty())
            <x-ui.empty icon="ri-megaphone-line" :title="__('No announcements yet')" :description="__('Share news, schedule changes or reminders with everyone enrolled in this course.')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Title') }}</th><th>{{ __('Author') }}</th><th>{{ __('Posted') }}</th><th></th></x-slot:head>
                @foreach ($announcements as $announcement)
                    <tr>
                        <td class="max-w-md">
                            <a href="{{ route('studio.announcements.edit', $announcement) }}" class="block truncate text-body-medium text-text-primary hover:underline">{{ $announcement->title }}</a>
                            <span class="block truncate text-caption-1-regular text-text-tertiary">{{ \Illuminate\Support\Str::limit(\App\Support\RichText::text($announcement->body), 120) }}</span>
                        </td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $announcement->author?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $announcement->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="route('studio.announcements.edit', $announcement)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                            <x-ui.confirm-form :action="route('studio.announcements.destroy', $announcement)" method="DELETE" :confirm="__('Delete this announcement?')">
                                <x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button>
                            </x-ui.confirm-form>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $announcements->links() }}
</x-layouts.app>
