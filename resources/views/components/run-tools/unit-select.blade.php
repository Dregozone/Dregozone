@props(['label'])

<flux:field>
    <flux:label for="paceUnit">{{ $label }}</flux:label>
    <flux:select id="paceUnit" wire:model="paceUnit" wire:change="valueChanged">
        <flux:select.option value="km">Kilometre (km)</flux:select.option>
        <flux:select.option value="miles">Mile</flux:select.option>
    </flux:select>
    <flux:error name="paceUnit" />
</flux:field>
