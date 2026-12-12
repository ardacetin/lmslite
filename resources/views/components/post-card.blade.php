@props(['post', 'large' => false])
@php $hues = ['from-accent-400 to-accent-700', 'from-emerald-400 to-teal-700', 'from-orange-400 to-rose-600', 'from-violet-400 to-indigo-700', 'from-cyan-400 to-blue-700']; @endphp
<a href="{{ route('blog.show', $post) }}" {{ $attributes->class(['group flex overflow-hidden rounded-2xl border border-border-button-default bg-background-primary-default shadow-xs transition-shadow hover:shadow-md', 'flex-col md:flex-row' => $large, 'flex-col' => ! $large]) }}>
    <div @class(['relative overflow-hidden bg-background-tertiary-default', 'aspect-[16/9] md:aspect-auto md:w-1/2' => $large, 'aspect-[16/9]' => ! $large])>
        @if ($post->cover_url)
            <img src="{{ $post->cover_url }}" alt="" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" loading="lazy">
        @else
            <div class="flex size-full items-end bg-linear-to-br {{ $hues[$post->id % count($hues)] }} p-5">
                <i class="ri-article-line text-[40px] leading-none text-white/40"></i>
            </div>
        @endif
        @if ($post->featured)<x-ui.chip color="yellow" icon="ri-star-fill" class="absolute top-2 start-2">{{ __('Featured') }}</x-ui.chip>@endif
    </div>
    <div @class(['flex flex-1 flex-col gap-2', 'p-6 md:justify-center' => $large, 'p-4' => ! $large])>
        @if (! empty($post->tags))
            <div class="flex flex-wrap gap-1">@foreach (array_slice($post->tags, 0, 3) as $t)<span class="text-caption-1-medium text-accent-600">#{{ $t }}</span>@endforeach</div>
        @endif
        <h3 @class(['text-text-primary', 'text-title-2-semibold' => $large, 'line-clamp-2 text-headline-semibold' => ! $large])>{{ $post->title }}</h3>
        <p @class(['text-text-secondary', 'text-body-regular' => $large, 'line-clamp-3 text-body-2-regular' => ! $large])>{{ $post->excerptText($large ? 260 : 160) }}</p>
        <div class="mt-auto flex flex-wrap items-center gap-x-2 gap-y-1 pt-2 text-caption-1-medium text-text-tertiary">
            @if ($post->authorVisible())<span class="flex items-center gap-1.5 whitespace-nowrap"><x-ui.avatar :user="$post->author" size="xs" />{{ $post->author->name }}</span>@endif
            @if ($post->dateVisible())<time datetime="{{ $post->published_at->toDateString() }}" class="whitespace-nowrap">{{ $post->published_at->translatedFormat('d M Y') }} ·</time>@endif
            <span class="whitespace-nowrap">{{ trans_choice(':count min read|:count min read', $post->readingMinutes()) }}</span>
        </div>
    </div>
</a>
