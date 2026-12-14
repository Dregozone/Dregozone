@extends('errors.layout')

@section('code', '404')
@section('heading', 'Page not found')
@section('message', 'That page doesn’t exist, or it has moved. Try one of these instead.')

@section('extra')
    @php
        // Latest posts help someone who followed a stale link. Any failure here just hides them.
        try {
            $latestPosts = \App\Models\BlogPost::published()
                ->orderByDesc('published_at')
                ->limit(3)
                ->get(['title', 'slug', 'published_at']);
        } catch (\Throwable) {
            $latestPosts = collect();
        }
    @endphp

    @if ($latestPosts->isNotEmpty())
        <section aria-labelledby="latest-posts" class="mt-10">
            <h2 id="latest-posts" class="font-mono text-xs uppercase tracking-[0.2em] text-dim">Latest posts</h2>
            <ul class="mt-4 space-y-3">
                @foreach ($latestPosts as $post)
                    <li>
                        <a href="{{ url('/blog/'.$post->slug) }}" class="text-ink underline decoration-edge underline-offset-4 hover:decoration-glow-teal">{{ $post->title }}</a>
                        <span class="ml-2 font-mono text-xs text-dim">{{ $post->published_at->format('j M Y') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
