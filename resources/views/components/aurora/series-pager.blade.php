@props(['nav'])

@if ($nav['previous'] || $nav['next'])
    <nav aria-label="More in {{ $nav['series']->title }}" class="mt-16 grid gap-4 sm:grid-cols-2" data-series-pager>
        @if ($nav['previous'])
            <a href="{{ route('blog.post', $nav['previous']) }}" rel="prev" class="aurora-glass group rounded-2xl p-5 transition-colors hover:border-glow-teal/40">
                <span class="font-mono text-xs text-dim">← Previous · part {{ $nav['position'] - 1 }}</span>
                <span class="mt-2 block text-ink group-hover:text-glow-teal">{{ $nav['previous']->title }}</span>
            </a>
        @else
            <span class="hidden sm:block" aria-hidden="true"></span>
        @endif
        @if ($nav['next'])
            <a href="{{ route('blog.post', $nav['next']) }}" rel="next" class="aurora-glass group rounded-2xl p-5 text-right transition-colors hover:border-glow-teal/40">
                <span class="font-mono text-xs text-dim">Next · part {{ $nav['position'] + 1 }} →</span>
                <span class="mt-2 block text-ink group-hover:text-glow-teal">{{ $nav['next']->title }}</span>
            </a>
        @endif
    </nav>
@endif
