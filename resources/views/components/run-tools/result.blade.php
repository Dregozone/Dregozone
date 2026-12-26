@props(['ready', 'readyLabel', 'details' => null])

{{-- The result is the point of the page, so it gets the most light. Only the result itself is
     announced to screen readers: a long table goes in the details slot, outside the live region. --}}
<div class="space-y-6 lg:sticky lg:top-24" data-reveal style="--i: 1">
    <div aria-live="polite" aria-atomic="true" @class([
        'relative overflow-hidden rounded-2xl border p-8 text-center transition-colors duration-700',
        'border-glow-teal/30 bg-glow-teal/5 shadow-[0_30px_80px_-40px_rgb(63_230_192/0.6)]' => $ready,
        'border-edge bg-panel' => ! $ready,
    ])>
        <p class="font-mono text-xs text-mute">{{ $ready ? "// {$readyLabel}" : '// awaiting input' }}</p>
        {{ $slot }}
    </div>
    {{ $details }}
</div>
