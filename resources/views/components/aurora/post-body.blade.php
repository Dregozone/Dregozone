@props(['content', 'cta' => true])

{{--
    A post's words with its reading aids: a table of contents (collapsible above the text,
    sticky beside it on wide screens) and, on long posts, a compact subscribe box between
    two top-level blocks. $content is an App\Support\PostContent.
--}}

@php
    $parts = $content->parts();
    $toc = $content->hasTableOfContents() ? $content->headings() : [];
@endphp

{{-- wire:ignore keeps the highlighted code and copy buttons when the page component re-renders (e.g. "Mark as read"); the words never change mid-visit. --}}
<div class="relative" wire:ignore>
    @if ($toc)
        <details class="aurora-glass group mb-10 rounded-2xl px-5 py-4 xl:hidden" data-toc>
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-mono text-xs text-mute [&::-webkit-details-marker]:hidden">
                <span><span class="text-glow-teal">#</span> contents</span>
                <span class="transition-transform group-open:rotate-90 motion-reduce:transition-none" aria-hidden="true">›</span>
            </summary>
            <x-aurora.post-toc :headings="$toc" class="mt-4" />
        </details>

        <nav aria-label="Contents" class="absolute inset-y-0 left-full ml-10 hidden w-48 xl:block">
            <div class="sticky top-28">
                <p class="mb-3 font-mono text-xs text-dim"><span class="text-glow-teal">#</span> contents</p>
                <x-aurora.post-toc :headings="$toc" />
            </div>
        </nav>
    @endif

    <article class="aurora-prose">
        {!! $parts[0] !!}

        @if ($cta && count($parts) === 2)
            <aside class="aurora-glass rounded-2xl p-6 sm:p-7" data-post-cta>
                <span class="aurora-eyebrow block">// enjoying this?</span>
                <span class="mt-3 mb-5 block text-xl font-medium leading-snug tracking-[-0.02em] text-ink">Get the next post in your inbox.</span>
                @livewire('newsletter-signup')
            </aside>
        @endif

        {!! $parts[1] ?? '' !!}
    </article>
</div>
