<x-layouts.app :title="$post->exists ? $post->title : __('New post')" width="max-w-5xl">
    <x-ui.page-header :title="$post->exists ? $post->title : __('New post')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Blog Posts') => route('studio.posts.index'), ($post->exists ? $post->title : __('New post')) => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($post->exists)
                @if ($post->isLive())<x-ui.chip color="green" size="subtle">{{ __('Published') }}</x-ui.chip>
                @elseif ($post->isScheduled())<x-ui.chip color="blue" size="subtle" icon="ri-time-line">{{ __('Scheduled') }}</x-ui.chip>
                @else<x-ui.chip size="subtle">{{ __('Draft') }}</x-ui.chip>@endif
                <x-ui.button :href="route('blog.show', $post)" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('View') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <form data-unsaved method="POST" action="{{ $post->exists ? route('studio.posts.update', $post) : route('studio.posts.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]"
          x-data="{ title: '', seo: '', meta: '', excerpt: '', read() { const f = this.$el.elements; this.title = f.title.value; this.seo = f.seo_title.value; this.meta = f.meta_description.value; this.excerpt = f.excerpt.value } }"
          x-init="read()" x-on:input="read()">
        @csrf
        @if ($post->exists) @method('PUT') @endif
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$post->title" required />
                    <x-ui.textarea name="excerpt" :label="__('Excerpt')" rows="2" :value="$post->excerpt" :hint="__('Shown on cards and in search results (max 500 characters). Generated from the text when empty.')" />
                    <x-ui.textarea name="body" :label="__('Content')" rows="18" :value="$post->body" markdown data-min-height="420px" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Search engine optimization')">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col gap-1 rounded-2lg border border-border-button-default p-4" aria-label="{{ __('Search result preview') }}">
                        <span class="text-caption-1-medium text-text-tertiary">{{ __('Search result preview') }}</span>
                        <span class="truncate text-caption-1-regular text-text-secondary">{{ $post->exists ? route('blog.show', $post) : route('blog.index').'/…' }}</span>
                        <span class="truncate text-headline-medium text-accent-700" x-text="(seo || title || @js(__('Post title'))) + @js(' · '.$lmsSettings['site_name'])"></span>
                        <span class="line-clamp-2 text-body-2-regular text-text-secondary" x-text="(meta || excerpt || @js(__('Generated from the text when empty.'))).slice(0, 160)"></span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <x-ui.input name="seo_title" :label="__('SEO title')" :value="$post->seo_title" maxlength="120" :hint="__('Shown in search results and browser tabs. Leave empty to use the post title.')" />
                        <span class="text-caption-1-regular" :class="(seo || title).length > 60 ? 'text-text-destructive' : 'text-text-tertiary'" x-text="(seo || title).length + ' / 60'"></span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <x-ui.textarea name="meta_description" :label="__('Meta description')" rows="3" :value="$post->meta_description" maxlength="320" :hint="__('Summary shown under the title in search results. Leave empty to use the excerpt.')" />
                        <span class="text-caption-1-regular" :class="(meta || excerpt).length > 160 ? 'text-text-destructive' : 'text-text-tertiary'" x-text="(meta || excerpt).length + ' / 160'"></span>
                    </div>
                    <x-ui.switch name="noindex" :checked="$post->noindex" :label="__('Hide from search engines')" :description="__('Adds noindex and leaves the post out of the sitemap.')" />
                    @if ($post->exists)
                        <div class="flex flex-col gap-2 border-t border-separator-border pt-4">
                            <span class="text-body-2-semibold text-text-primary">{{ __('SEO checklist') }} <span class="text-caption-1-regular text-text-tertiary">({{ __('after saving') }})</span></span>
                            <ul class="flex flex-col gap-2">
                                @foreach ($post->seoChecks() as $check)
                                    <li class="flex items-start gap-2 text-body-2-regular">
                                        <i @class(['mt-0.5 text-[16px]', 'ri-checkbox-circle-fill text-green-600' => $check['ok'], 'ri-error-warning-fill text-amber-500' => ! $check['ok']]) aria-hidden="true"></i>
                                        <span><span class="text-text-primary">{{ $check['label'] }}</span> <span class="sr-only">{{ $check['ok'] ? __('passed') : __('needs work') }}</span><span class="text-text-tertiary">— {{ $check['hint'] }}</span></span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </x-ui.card>
        </div>
        <div class="flex flex-col gap-5 lg:self-start" data-sticky>
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.switch name="published" :checked="$post->published" :label="__('Published')" :description="__('Visible on the blog from the publish date.')" />
                    <x-ui.input name="published_at" type="datetime-local" :label="__('Publish date')" :value="$post->published_at?->format('Y-m-d\TH:i')" :hint="__('Leave empty to publish now. A future date schedules the post.')" />
                    <x-ui.switch name="featured" :checked="$post->featured" :label="__('Featured')" :description="__('Highlighted at the top of the blog.')" />
                    <x-ui.switch name="show_author" :checked="$post->show_author" :label="__('Show author')" :description="__('The author\'s name and photo on the post and its card.')" />
                    <x-ui.switch name="show_date" :checked="$post->show_date" :label="__('Show date')" :description="__('The publish date on the post and its card.')" />
                    <x-ui.switch name="show_toc" :checked="$post->show_toc" :label="__('Table of contents')" :description="__('Listed above the text when it has at least :count subheadings.', ['count' => \App\Models\Post::TOC_MIN])" />
                    <x-ui.input name="tags" :label="__('Tags')" :value="implode(', ', $post->tags ?? [])" :hint="__('Comma separated')" />
                    <x-ui.field :label="__('Cover image')" name="cover">
                        @if ($post->cover_url)
                            <img src="{{ $post->cover_url }}" alt="" class="mb-2 aspect-video w-full rounded-2lg object-cover">
                            <x-ui.checkbox name="remove_cover" :label="__('Remove image')" />
                        @endif
                        <input type="file" name="cover" accept="image/*" class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                </div>
                <x-slot:footer>
                    @if ($post->exists)
                        <button type="submit" form="delete-post" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>
                    @endif
                    <x-ui.button icon="ri-save-line">{{ $post->exists ? __('Save') : __('Create post') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </form>
    @if ($post->exists)
        <form id="delete-post" method="POST" action="{{ route('studio.posts.destroy', $post) }}" onsubmit="return confirm(@js(__('Delete this post? This cannot be undone.')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
