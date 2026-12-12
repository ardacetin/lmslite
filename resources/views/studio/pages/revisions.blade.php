<x-layouts.app :title="__('Revisions: :title', ['title' => $page->title])" width="max-w-5xl">
    <x-ui.page-header :title="__('Revisions')" :description="__('Every save keeps a copy of the title and text (the last :count). Restoring a copy saves it as a new revision, so nothing is lost.', ['count' => \App\Models\Page::REVISIONS])">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Pages') => route('studio.pages.index'), $page->title => route('studio.pages.edit', $page), __('Revisions') => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            <x-ui.button :href="route('studio.pages.edit', $page)" variant="secondary" icon="ri-arrow-left-line">{{ __('Back to editor') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 flex flex-col gap-3" x-data="{ open: null }">
        @forelse ($revisions as $revision)
            <x-ui.card :padding="false">
                <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span class="text-body-semibold text-text-primary">
                            {{ $revision->created_at->translatedFormat('d F Y H:i') }}
                            @if ($loop->first)<x-ui.chip color="green" class="ms-1">{{ __('Current') }}</x-ui.chip>@endif
                        </span>
                        <span class="truncate text-caption-1-regular text-text-tertiary">{{ $revision->user?->name ?? __('Unknown') }} · {{ $revision->title }}</span>
                    </div>
                    <x-ui.button type="button" variant="ghost" size="small" icon="ri-eye-line" @click="open = open === {{ $revision->id }} ? null : {{ $revision->id }}">
                        <span x-text="open === {{ $revision->id }} ? @js(__('Hide')) : @js(__('Preview'))">{{ __('Preview') }}</span>
                    </x-ui.button>
                    @unless ($loop->first)
                        <x-ui.confirm-form :action="route('studio.pages.revisions.restore', [$page, $revision])" :confirm="__('Restore this revision? The current text is kept as a revision too.')">
                            <x-ui.button variant="secondary" size="small" icon="ri-history-line">{{ __('Restore') }}</x-ui.button>
                        </x-ui.confirm-form>
                    @endunless
                </div>
                <div x-show="open === {{ $revision->id }}" x-cloak class="border-t border-separator-border px-6 py-5">
                    <h2 class="mb-4 text-title-3-semibold text-text-primary">{{ $revision->title }}</h2>
                    <div class="prose-lms">{!! \App\Support\RichText::sanitize($revision->body) !!}</div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty icon="ri-history-line" :title="__('No revisions yet')" :description="__('A revision is saved each time the page is saved.')" /></x-ui.card>
        @endforelse
    </div>
</x-layouts.app>
