<?php

use App\Livewire\Concerns\HasRunInputs;
use App\Support\RunTools\Duration;
use App\Support\RunTools\SplitPlanner;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('components.layouts.main', ['description' => 'Free running split planner: turn a target time and distance into a table of even or negative splits for every kilometre or mile.'])] #[Title('Split Planner')] class extends Component
{
    use HasRunInputs;

    /** How much faster the second half is, in percent, by the strategy's label. */
    public const array STRATEGIES = [
        0 => 'Even splits',
        1 => 'Second half 1% faster',
        2 => 'Second half 2% faster',
        3 => 'Second half 3% faster',
    ];

    #[Url(as: 'unit')]
    public string $paceUnit = 'km';

    #[Url(as: 'faster')]
    public int|string|null $secondHalfFasterBy = 0;

    /** @var array{averagePace: string, firstHalf: string, secondHalf: string, splits: list<array{mark: string, length: ?string, split: string, elapsed: string}>}|null */
    public ?array $plan = null;

    public string $shareUrl = '';

    public function calculate(): void
    {
        $this->valueChanged();
        $this->validateRun([
            'paceUnit' => $this->unitRules(),
            'secondHalfFasterBy' => ['required', Rule::in(array_keys(self::STRATEGIES))],
        ]);

        $plan = SplitPlanner::plan(
            distance: $this->totalMetres(),
            time: $this->totalSeconds(),
            unit: $this->paceUnit,
            secondHalfFasterBy: (int) $this->secondHalfFasterBy,
        );

        $precision = $this->paceUnit === 'km' ? 3 : 2;

        $this->plan = [
            'averagePace' => Duration::format($plan['averagePace']),
            'firstHalf' => Duration::format($plan['firstHalf']),
            'secondHalf' => Duration::format($plan['secondHalf']),
            'splits' => array_map(function (array $split) use ($precision): array {
                $length = (string) round($split['length'], $precision);

                return [
                    'mark' => (string) round($split['mark'], $precision),
                    'length' => $length === '1' ? null : $length,
                    'split' => Duration::format($split['split']),
                    'elapsed' => Duration::format($split['elapsed']),
                ];
            }, $plan['splits']),
        ];
        $this->shareUrl = $this->shareUrlFor('run-tools.split-planner', [
            'unit' => $this->paceUnit,
            'faster' => (int) $this->secondHalfFasterBy,
        ]);
    }

    public function valueChanged(): void
    {
        $this->reset(['plan', 'shareUrl']);
    }
};
?>

<div>
    <x-aurora.page-header path="~/tools/splits" eyebrow="./splits --plan"
        description="Turn a target time into a split for every kilometre or mile, run evenly or with a faster second half.">
        <x-slot:title>Split Planner</x-slot:title>
    </x-aurora.page-header>

    <section class="px-6 py-14 lg:py-20">
        <div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.15fr_1fr] lg:items-start">
            <div class="aurora-glass rounded-2xl p-6 sm:p-8" data-reveal>
                <fieldset class="space-y-8">
                    <legend class="sr-only">Split planner inputs</legend>

                    <x-run-tools.inputs distance-hint="e.g. half marathon = 21 km + 97 m | marathon = 42 km + 195 m" time-hint="Your target, e.g. 3 hr + 45 min" />
                    <x-run-tools.unit-select label="Show splits per" />

                    <flux:field>
                        <flux:label for="secondHalfFasterBy">Even or negative split</flux:label>
                        <flux:select id="secondHalfFasterBy" wire:model="secondHalfFasterBy" wire:change="valueChanged">
                            @foreach ($this::STRATEGIES as $percent => $label)
                                <flux:select.option value="{{ $percent }}">{{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:error name="secondHalfFasterBy" />
                    </flux:field>

                    <x-run-tools.submit>Plan My Splits</x-run-tools.submit>
                </fieldset>
            </div>

            @php $unitName = $paceUnit === 'miles' ? 'mile' : 'km'; @endphp

            <x-run-tools.result :ready="$plan !== null" ready-label="your average pace">
                @if ($plan)
                    <p class="aurora-gradient-text mt-5 text-4xl font-medium tracking-[-0.04em] sm:text-5xl">{{ $plan['averagePace'] }} per {{ $unitName }}</p>
                    <p class="mt-4 text-sm text-mute">First half {{ $plan['firstHalf'] }}, second half {{ $plan['secondHalf'] }}.</p>
                    <x-run-tools.copy-link :url="$shareUrl" />
                @else
                    <p class="mt-5 font-mono text-5xl text-dim/60 sm:text-6xl">--:--</p>
                    <p class="mt-4 text-sm text-dim">Your splits appear here once you calculate.</p>
                @endif

                <x-slot:details>
                    @if ($plan)
                        <div class="aurora-glass rounded-2xl p-6 sm:p-8">
                            <table class="w-full text-left text-sm tabular-nums">
                                <caption class="mb-3 text-left text-xs text-mute">Times are rounded to the nearest second.</caption>
                                <thead class="border-b border-edge-strong font-mono text-xs text-mute">
                                    <tr>
                                        <th scope="col" class="py-2 font-normal">{{ $unitName }}</th>
                                        <th scope="col" class="py-2 text-right font-normal">split</th>
                                        <th scope="col" class="py-2 text-right font-normal">elapsed</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-edge">
                                    @foreach ($plan['splits'] as $split)
                                        <tr>
                                            <th scope="row" class="py-2 font-normal text-mute">
                                                {{ $split['mark'] }}
                                                @if ($split['length'])
                                                    <span class="text-xs">(last {{ $split['length'] }})</span>
                                                @endif
                                            </th>
                                            <td class="py-2 text-right text-ink">{{ $split['split'] }}</td>
                                            <td class="py-2 text-right text-mute">{{ $split['elapsed'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-slot:details>
            </x-run-tools.result>
        </div>

        <x-run-tools.made-by />
    </section>
</div>
