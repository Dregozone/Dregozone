<div>
    <x-aurora.page-header :path="'~/blog/series/'.$series->slug" eyebrow="ls series/" width="max-w-4xl" :description="$series->description">
        <x-slot:title>{{ $series->title }}</x-slot:title>

        <div class="flex flex-wrap items-center gap-3 font-mono text-xs text-dim">
            <a href="{{ route('blog') }}" class="text-mute transition-colors hover:text-glow-cyan">← cd ../blog</a>
            <span aria-hidden="true">·</span>
            <span>{{ $posts->count() }} {{ Str::plural('part', $posts->count()) }}</span>
        </div>
    </x-aurora.page-header>

    <section class="px-6 py-14 lg:py-20">
        <ol class="mx-auto max-w-3xl space-y-4" data-series-parts>
            @foreach ($posts as $post)
                <li>
                    <a href="{{ route('blog.post', $post) }}" class="aurora-glass group flex gap-5 rounded-2xl p-6 transition-colors hover:border-glow-teal/40" wire:key="part-{{ $post->id }}">
                        <span class="font-mono text-2xl leading-none text-glow-teal">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="min-w-0">
                            <span class="block text-lg font-medium text-ink group-hover:text-glow-teal">{{ $post->title }}</span>
                            <span class="mt-2 block text-sm leading-relaxed text-mute">{{ $post->excerpt }}</span>
                            <time datetime="{{ $post->published_at->toDateString() }}" class="mt-3 block font-mono text-xs text-dim">{{ $post->published_at->format('j M Y') }}</time>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    </section>
</div>
