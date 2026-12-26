@props(['url'])

{{-- wire:key: a new result gets a fresh button, so "Copied" never refers to an earlier link. --}}
<div class="mt-6" wire:key="copy-{{ md5($url) }}"
    x-data="{ label: 'Copy link', copy() { Promise.resolve(navigator.clipboard?.writeText(@js($url)) ?? Promise.reject()).then(() => this.label = 'Copied ✓', () => this.label = 'Couldn\'t copy').then(() => setTimeout(() => this.label = 'Copy link', 2000)) } }">
    <button type="button" @click="copy()" data-share-url="{{ $url }}"
        class="inline-flex h-9 cursor-pointer items-center rounded-full border border-edge-strong px-4 font-mono text-xs text-mute transition-colors hover:border-glow-teal/50 hover:text-glow-teal">
        <span x-text="label">Copy link</span>
    </button>
</div>
