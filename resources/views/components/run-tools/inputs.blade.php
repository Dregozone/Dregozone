@props([
    'distanceHint' => 'e.g. 2 km + 400 m = 2.4 km | half marathon = 21 km + 97 m',
    'timeHint' => 'e.g. 1 hr + 35 min + 30 sec',
])

{{-- Distance and time fields for a running tool: pairs with the HasRunInputs trait. --}}
@php
    $groups = [
        ['id' => 'distance', 'columns' => 'grid-cols-2', 'hint' => $distanceHint, 'fields' => ['distanceKm' => 'Kilometres', 'distanceM' => 'Metres']],
        ['id' => 'time', 'columns' => 'grid-cols-3', 'hint' => $timeHint, 'fields' => ['timeHours' => 'Hours', 'timeMinutes' => 'Minutes', 'timeSecs' => 'Seconds']],
    ];
@endphp

@foreach ($groups as $group)
    <div>
        <p class="mb-3 font-mono text-xs text-glow-teal" id="{{ $group['id'] }}-group-label">// {{ $group['id'] }}</p>
        <div class="grid {{ $group['columns'] }} items-start gap-4" role="group" aria-labelledby="{{ $group['id'] }}-group-label">
            @foreach ($group['fields'] as $name => $label)
                <flux:field>
                    <flux:label for="{{ $name }}">{{ $label }}</flux:label>
                    <flux:input id="{{ $name }}" wire:model="{{ $name }}" wire:change="valueChanged" type="number" min="0" placeholder="0" />
                    <flux:error name="{{ $name }}" />
                </flux:field>
            @endforeach
        </div>
        <p class="mt-2 font-mono text-[11px] text-dim">{{ $group['hint'] }}</p>
    </div>
@endforeach
