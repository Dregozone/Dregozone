<button type="button" wire:click="calculate()" class="aurora-button w-full">
    <span wire:loading.remove wire:target="calculate">{{ $slot }}</span>
    <span wire:loading wire:target="calculate">Calculating…</span>
</button>
