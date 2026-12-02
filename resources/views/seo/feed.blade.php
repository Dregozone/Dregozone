{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/" xmlns:dc="http://purl.org/dc/elements/1.1/">
    <channel>
        <title>Anders Learmonth — Blog</title>
        <link>{{ route('blog') }}</link>
        <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml" />
        <description>Field notes on Laravel, local AI tooling and building things that feel effortless.</description>
        <language>en-gb</language>
        @if ($posts->isNotEmpty())
            <lastBuildDate>{{ $posts->first()->published_at->toRssString() }}</lastBuildDate>
        @endif
@foreach ($posts as $post)
@php
    $summary = $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->content), 300);
    $image = $post->socialCardUrl();
@endphp
        <item>
            <title>{{ $post->title }}</title>
            <link>{{ route('blog.post', $post) }}</link>
            <guid isPermaLink="true">{{ route('blog.post', $post) }}</guid>
            <pubDate>{{ $post->published_at->toRssString() }}</pubDate>
            <dc:creator>{{ \App\Support\StructuredData::AUTHOR_NAME }}</dc:creator>
            <description>{{ $summary }}</description>
            @foreach ($post->tags ?? [] as $tag)
                <category>{{ $tag }}</category>
            @endforeach
            @if ($image)
                <enclosure url="{{ $image }}" type="image/jpeg" length="0" />
                <media:content url="{{ $image }}" medium="image" type="image/jpeg" width="1200" height="630" />
            @endif
        </item>
@endforeach
    </channel>
</rss>
