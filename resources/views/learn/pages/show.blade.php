<x-layouts.app :title="$page->title" width="max-w-3xl" :description="$page->description()">
    <article class="flex flex-col gap-6 pt-4">
        <header class="flex flex-col gap-3 border-b border-separator-border pb-6">
            @unless ($page->published)
                <div><x-ui.chip color="orange" icon="ri-eye-off-line">{{ __('Draft: only admins can see this page') }}</x-ui.chip></div>
            @endunless
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h1 class="text-display-4-semibold text-balance text-text-primary">{{ $page->title }}</h1>
                @can('manage-settings')
                    <x-ui.button :href="route('studio.pages.edit', $page)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit') }}</x-ui.button>
                @endcan
            </div>
        </header>
        <div class="prose-lms">{!! $page->body_html !!}</div>
    </article>
</x-layouts.app>
