@props(['nav', 'post'])

{{-- "Part 2 of 4 in …": every live part of the series, the one being read highlighted. --}}
<nav aria-label="Series: {{ $nav['series']->title }}" class="aurora-glass mb-12 rounded-2xl p-6" data-series-box>
    <p class="font-mono text-xs text-dim">
        Part {{ $nav['position'] }} of {{ $nav['total'] }} in
        <a href="{{ route('blog.series', $nav['series']) }}" class="text-glow-cyan underline-offset-4 hover:underline">{{ $nav['series']->title }}</a>
    </p>
    <ol class="mt-4 space-y-2 text-sm">
        @foreach ($nav['parts'] as $part)
            <li class="flex gap-3">
                <span class="w-6 shrink-0 text-right font-mono text-xs leading-6 text-dim">{{ $loop->iteration }}.</span>
                @if ($part->is($post))
                    <span class="font-medium text-ink" aria-current="page">{{ $part->title }}</span>
                @else
                    <a href="{{ route('blog.post', $part) }}" class="text-mute transition-colors hover:text-ink">{{ $part->title }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
