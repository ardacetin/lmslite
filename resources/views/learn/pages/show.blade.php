@php
    $template = $page->template ?: 'default';
    $width = match ($template) { 'wide', 'blank' => 'max-w-6xl', 'sidebar' => 'max-w-5xl', default => 'max-w-3xl' };
    $crumbs = [];
    foreach ($ancestors as $ancestor) {
        $crumbs[$ancestor->menuTitle()] = $ancestor->isLive() ? $ancestor->url() : null;
    }
    $crumbs[$page->title] = null;
    $isAdmin = auth()->user()?->can('manage-settings');
@endphp
<x-layouts.app :title="$page->isFrontPage() ? null : $page->seoTitle()" :width="$width" :description="$page->description()" :og-image="$page->featured_image_url" :noindex="! $page->isLive() || $page->noindex || $page->visibility !== 'public'">
    @if ($isAdmin && ! $page->isLive())
        <x-ui.notification type="info" class="mb-5">
            {{ $page->isScheduled()
                ? __('This page is scheduled for :date and is not visible to visitors yet.', ['date' => $page->published_at->translatedFormat('d M Y H:i')])
                : __('This page is a draft and is only visible to admins.') }}
        </x-ui.notification>
    @endif

    @if ($template !== 'blank' && ! $page->isFrontPage() && $ancestors)
        <x-ui.breadcrumb :items="$crumbs" class="mb-5" />
    @endif

    <div @class(['grid gap-8', 'lg:grid-cols-[220px_minmax(0,1fr)]' => $nav && count($nav['items'])])>
        @if ($nav && count($nav['items']))
            <aside class="order-last lg:order-first">
                <nav aria-label="{{ __('Pages in this section') }}" class="flex flex-col gap-1 lg:sticky lg:top-24">
                    <a href="{{ $nav['root']->url() }}" @class(['rounded-lg px-3 py-2 text-body-semibold', 'bg-background-secondary-default text-text-primary' => $nav['root']->is($page), 'text-text-primary hover:bg-background-secondary-hover' => ! $nav['root']->is($page)])
                       @if ($nav['root']->is($page)) aria-current="page" @endif>{{ $nav['root']->menuTitle() }}</a>
                    @foreach ($nav['items'] as $item)
                        <a href="{{ $item['page']->url() }}" style="padding-inline-start: {{ 0.75 + ($item['depth'] - 1) * 0.875 }}rem"
                           @class(['rounded-lg py-1.5 pe-3 text-body-2-regular', 'bg-background-secondary-default text-text-primary font-medium' => $item['page']->is($page), 'text-text-secondary hover:bg-background-secondary-hover hover:text-text-primary' => ! $item['page']->is($page)])
                           @if ($item['page']->is($page)) aria-current="page" @endif>{{ $item['page']->menuTitle() }}</a>
                    @endforeach
                </nav>
            </aside>
        @endif

        <article class="flex min-w-0 flex-col gap-6">
            @if ($template !== 'blank')
                <header class="flex flex-col gap-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h1 class="text-display-4-semibold text-balance text-text-primary">{{ $page->title }}</h1>
                        @if ($isAdmin)
                            <x-ui.button :href="route('studio.pages.edit', $page)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit page') }}</x-ui.button>
                        @endif
                    </div>
                </header>
                @if ($page->featured_image_url)
                    <img src="{{ $page->featured_image_url }}" alt="" class="aspect-[21/9] w-full rounded-2xl border border-border-button-default object-cover" fetchpriority="high">
                @endif
            @elseif ($isAdmin)
                <div class="flex justify-end"><x-ui.button :href="route('studio.pages.edit', $page)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit page') }}</x-ui.button></div>
            @endif

            <div class="prose-lms text-[16px]">{!! $page->body_html !!}</div>
        </article>
    </div>
</x-layouts.app>
