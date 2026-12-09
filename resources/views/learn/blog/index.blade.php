<x-layouts.app :title="__('Blog')" :description="__('News, guides and stories from our team.').' '.__($lmsSettings['site_tagline'])">
    @push('head')
        <link rel="alternate" type="application/rss+xml" title="{{ $lmsSettings['site_name'] }} — {{ __('Blog') }}" href="{{ route('blog.feed') }}">
    @endpush

    <x-ui.page-header :title="__('Blog')" :description="__('News, guides and stories from our team.')">
        <x-slot:actions>
            <x-ui.button :href="route('blog.feed')" variant="ghost" icon="ri-rss-line" target="_blank">RSS</x-ui.button>
            @can('create', \App\Models\Post::class)
                <x-ui.button :href="route('studio.posts.create')" icon="ri-add-line">{{ __('New post') }}</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 flex flex-col gap-5">
        <form method="GET" class="flex flex-col gap-2 sm:flex-row sm:items-center">
            @if ($tag)<input type="hidden" name="tag" value="{{ $tag }}">@endif
            <x-ui.input name="q" icon="ri-search-line" :value="$search" :placeholder="__('Search posts…')" class="sm:w-72" />
            <x-ui.button variant="secondary">{{ __('Search') }}</x-ui.button>
            @if ($search || $tag)
                <x-ui.button :href="route('blog.index')" variant="ghost" icon="ri-close-line">{{ __('Clear filters') }}</x-ui.button>
            @endif
        </form>

        @if ($tags->isNotEmpty())
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tags as $name => $count)
                    <a href="{{ route('blog.index', ['tag' => $name]) }}" @class(['rounded-md px-2 py-1 text-caption-1-medium transition-colors',
                        'bg-accent-500 text-white' => $tag === $name,
                        'bg-background-tertiary-default text-text-secondary hover:bg-background-tertiary-hover' => $tag !== $name])>#{{ $name }} <span class="opacity-60">{{ $count }}</span></a>
                @endforeach
            </div>
        @endif

        @if ($featured)
            <x-post-card :post="$featured" large />
        @endif

        @if ($posts->isEmpty() && ! $featured)
            <x-ui.card><x-ui.empty icon="ri-article-line" :title="__('No posts found')" :description="$search || $tag ? __('Try a different search or tag.') : __('Posts will appear here once they are published.')" /></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)<x-post-card :post="$post" />@endforeach
            </div>
            {{ $posts->links() }}
        @endif
    </div>
</x-layouts.app>
