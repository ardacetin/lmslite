<x-layouts.app :title="__('Blog Posts')">
    <x-ui.page-header :title="__('Blog Posts')" :description="__('Write and publish posts for the blog.')">
        <x-slot:actions>
            <x-ui.button :href="route('blog.index')" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('View blog') }}</x-ui.button>
            <x-ui.button :href="route('studio.posts.create')" icon="ri-add-line">{{ __('New post') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row">
            <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" />
            <div class="sm:w-48"><x-ui.select name="status" size="small" :value="$status" :placeholder="__('All statuses')" :options="['published' => __('Published'), 'scheduled' => __('Scheduled'), 'draft' => __('Draft')]" onchange="this.form.submit()" /></div>
        </form>
        @if ($posts->isEmpty())
            <x-ui.empty filterable icon="ri-quill-pen-line" :title="__('No posts yet')"><x-ui.button :href="route('studio.posts.create')" icon="ri-add-line">{{ __('New post') }}</x-ui.button></x-ui.empty>
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Title') }}</th><th>{{ __('Status') }}</th><th>{{ __('Publish date') }}</th><th>{{ __('Views') }}</th><th></th></x-slot:head>
                @foreach ($posts as $post)
                    <tr>
                        <td>
                            <a href="{{ route('studio.posts.edit', $post) }}" class="text-body-semibold text-text-primary hover:underline">{{ $post->title }}</a>
                            <div class="text-caption-1-regular text-text-tertiary">{{ $post->author?->name ?? '—' }}@if($post->featured) · <i class="ri-star-fill text-yellow-500"></i> {{ __('Featured') }}@endif</div>
                        </td>
                        <td>
                            @if ($post->isLive())<x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>
                            @elseif ($post->isScheduled())<x-ui.chip color="blue" icon="ri-time-line">{{ __('Scheduled') }}</x-ui.chip>
                            @else<x-ui.chip>{{ __('Draft') }}</x-ui.chip>@endif
                        </td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $post->published_at?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                        <td class="tabular-nums">{{ number_format($post->views_count) }}</td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="route('blog.show', $post)" variant="ghost" size="small" icon="ri-external-link-line" icon-only target="_blank">{{ __('View') }}</x-ui.button>
                            <x-ui.button :href="route('studio.posts.edit', $post)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $posts->links() }}
</x-layouts.app>
