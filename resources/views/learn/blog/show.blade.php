<x-layouts.app :title="$post->title" width="max-w-3xl" :description="$post->excerptText(160)" :og-image="$post->cover_url" og-type="article" :noindex="! $post->isLive()">
    @push('head')
        @if ($post->published_at)<meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">@endif
        <script type="application/ld+json">{!! \App\Support\Seo::jsonLd(array_filter([
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $post->excerptText(160),
            'image' => \App\Support\Seo::image($post->cover_url),
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name, 'url' => route('profile.show', $post->author)] : null,
            'publisher' => \App\Support\Seo::organization(),
            'mainEntityOfPage' => route('blog.show', $post),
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
                @if ($post->author)
                    <a href="{{ route('profile.show', $post->author) }}" class="flex items-center gap-2 text-text-secondary hover:text-text-primary"><x-ui.avatar :user="$post->author" size="sm" />{{ $post->author->name }}</a>
                    <span>·</span>
                @endif
                @if ($post->published_at)<time datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->translatedFormat('d F Y') }}</time><span>·</span>@endif
                <span>{{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}</span>
                @can('update', $post)
                    <x-ui.button :href="route('studio.posts.edit', $post)" variant="secondary" size="small" icon="ri-edit-line" class="ms-auto">{{ __('Edit post') }}</x-ui.button>
                @endcan
            </div>
        </header>

        @if ($post->cover_url)
            <img src="{{ $post->cover_url }}" alt="" class="aspect-[16/9] w-full rounded-2xl border border-border-button-default object-cover">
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
