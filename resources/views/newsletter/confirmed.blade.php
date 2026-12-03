<x-layouts.main :title="$heading">
    <section class="flex min-h-[70vh] items-center justify-center px-6 py-24">
        <div class="aurora-glass w-full max-w-md rounded-2xl p-8 text-center" data-newsletter-confirmation>
            @if ($success)
                <div class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-full bg-glow-teal/15 text-glow-teal shadow-[0_0_24px_rgb(63_230_192/0.35)]">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
            @else
                <div class="mx-auto mb-6 flex h-14 w-14 items-center justify-center rounded-full bg-rose-400/15 text-rose-300">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            @endif

            <p class="aurora-eyebrow mb-3">// newsletter</p>
            <h1 class="text-2xl font-medium tracking-[-0.02em] text-ink">{{ $heading }}</h1>
            <p class="mt-3 leading-relaxed text-mute">{{ $message }}</p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                <a href="{{ route('blog') }}" class="aurora-cta">Read the blog <span aria-hidden="true">→</span></a>
                <a href="{{ route('home') }}" class="text-sm text-mute transition-colors hover:text-ink">Back to home</a>
            </div>
        </div>
    </section>
</x-layouts.main>
