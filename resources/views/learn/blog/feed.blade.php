{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
    <channel>
        <title>{{ setting('site_name') }} — {{ __('Blog') }}</title>
        <link>{{ route('blog.index') }}</link>
        <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
        <description>{{ __(setting('site_tagline')) }}</description>
        <language>{{ app()->getLocale() }}</language>
        @if ($posts->isNotEmpty())<lastBuildDate>{{ $posts->first()->published_at->toRfc2822String() }}</lastBuildDate>@endif
        @foreach ($posts as $post)
            <item>
                <title>{{ $post->title }}</title>
                <link>{{ route('blog.show', $post) }}</link>
                <guid isPermaLink="true">{{ route('blog.show', $post) }}</guid>
                <pubDate>{{ $post->published_at->toRfc2822String() }}</pubDate>
                @if ($post->authorVisible())<dc:creator>{{ $post->author->name }}</dc:creator>@endif
                @foreach ($post->tags ?? [] as $t)<category>{{ $t }}</category>@endforeach
                <description>{{ $post->excerptText(300) }}</description>
            </item>
        @endforeach
    </channel>
</rss>
