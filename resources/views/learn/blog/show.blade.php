<x-layouts.app :title="$post->seoTitle()" width="max-w-3xl" :description="$post->seoDescription()" :og-image="$post->cover_url" og-type="article" :noindex="! $post->isLive() || $post->noindex">
    @push('head')
        @if ($post->published_at)<meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">@endif
        @if ($post->updated_at)<meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">@endif
        @if ($post->authorVisible())<meta name="author" content="{{ $post->author->name }}">@endif
        @foreach ($post->tags ?? [] as $t)<meta property="article:tag" content="{{ $t }}">@endforeach
        @if ($post->cover_url)<meta property="og:image:alt" content="{{ $post->title }}">@endif
        <script type="application/ld+json">{!! \App\Support\Seo::jsonLd(array_filter([
            '@type' => 'BlogPosting',
            'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
            'description' => $post->seoDescription(),
            'image' => \App\Support\Seo::image($post->cover_url),
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => $post->authorVisible() ? ['@type' => 'Person', 'name' => $post->author->name, 'url' => route('profile.show', $post->author)] : \App\Support\Seo::organization(),
            'publisher' => \App\Support\Seo::organization(),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => route('blog.show', $post)],
            'url' => route('blog.show', $post),
            'inLanguage' => str_replace('_', '-', app()->getLocale()),
            'keywords' => $post->tags ? implode(', ', $post->tags) : null,
            'wordCount' => $post->wordCount(),
            'timeRequired' => 'PT'.$post->readingMinutes().'M',
        ])) !!}</script>
        <link rel="alternate" type="application/rss+xml" title="{{ $lmsSettings['site_name'] }} — {{ __('Blog') }}" href="{{ route('blog.feed') }}">
    @endpush

    <x-ui.breadcrumb :items="[__('Blog') => route('blog.index'), $post->title => null]" class="mb-5" />

    @unless ($post->isLive())
        <x-ui.notification type="info" class="mb-5">
            {{ $post->isScheduled() ? __('This post is scheduled for :date and is not visible to readers yet.', ['date' => $post->published_at->translatedFormat('d M Y H:i')]) : __('This post is a draft and is not visible to readers.') }}
        </x-ui.notification>
    @endunless

    <article class="flex flex-col gap-6">
        <header class="flex flex-col gap-3">
            @if (! empty($post->tags))
                <div class="flex flex-wrap gap-1.5">@foreach ($post->tags as $t)<a href="{{ route('blog.index', ['tag' => $t]) }}"><x-ui.chip color="blue">#{{ $t }}</x-ui.chip></a>@endforeach</div>
            @endif
            <h1 class="text-display-4-semibold text-text-primary">{{ $post->title }}</h1>
            @if ($post->excerpt)<p class="text-headline-regular text-text-secondary">{{ $post->excerpt }}</p>@endif
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-body-2-medium text-text-tertiary">
                @if ($post->authorVisible())
                    <a href="{{ route('profile.show', $post->author) }}" rel="author" class="flex items-center gap-2 text-text-secondary hover:text-text-primary"><x-ui.avatar :user="$post->author" size="sm" />{{ $post->author->name }}</a>
                    <span aria-hidden="true">·</span>
                @endif
                @if ($post->dateVisible())<time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('d F Y') }}</time><span aria-hidden="true">·</span>@endif
                <span>{{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}</span>
                @can('update', $post)
                    <x-ui.button :href="route('studio.posts.edit', $post)" variant="secondary" size="small" icon="ri-edit-line" class="ms-auto">{{ __('Edit post') }}</x-ui.button>
                @endcan
            </div>
        </header>

        @if ($post->cover_url)
            <img src="{{ $post->cover_url }}" alt="{{ $post->title }}" class="aspect-[16/9] w-full rounded-2xl border border-border-button-default object-cover" fetchpriority="high">
        @endif

        @if ($toc = $post->toc())
            <nav aria-labelledby="toc-title" class="rounded-2xl border border-border-button-default bg-background-secondary-default p-5" x-data="{ open: true }">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="toc-title" class="text-headline-semibold text-text-primary">{{ __('Table of contents') }}</h2>
                    <button type="button" class="flex items-center gap-1 rounded-lg px-2 py-1 text-body-2-medium text-text-secondary hover:bg-background-tertiary-default hover:text-text-primary" x-on:click="open = ! open" :aria-expanded="open.toString()" aria-controls="toc-list">
                        <span x-text="open ? @js(__('Hide')) : @js(__('Show'))">{{ __('Hide') }}</span>
                        <i class="ri-arrow-down-s-line text-[18px] transition-transform" :class="open || '-rotate-90'" aria-hidden="true"></i>
                    </button>
                </div>
                <ol id="toc-list" class="mt-3 flex flex-col gap-1.5" x-show="open">
                    @foreach ($toc as $item)
                        <li @class(['ps-4' => $item['level'] === 3])>
                            <a href="#{{ $item['id'] }}" class="text-body-2-regular text-text-secondary underline-offset-2 hover:text-accent-600 hover:underline">{{ $item['text'] }}</a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <div class="prose-lms text-[16px]">{!! $post->body_html !!}</div>
    </article>

    @if ($related->isNotEmpty())
        <section class="mt-12 border-t border-separator-border pt-8">
            <h2 class="mb-4 text-title-3-semibold text-text-primary">{{ __('Keep reading') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)<x-post-card :post="$item" />@endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
