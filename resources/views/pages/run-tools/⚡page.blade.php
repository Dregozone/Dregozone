<?php

use App\Livewire\Concerns\HasRunInputs;
use Dregozone\RunTools\PaceCalculator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('components.layouts.main', ['description' => 'Free running pace calculator: enter a distance and finish time to get the pace per kilometre or per mile you need to hold.'])] #[Title('Pace Calculator')] class extends Component
{
    use HasRunInputs;

    #[Url(as: 'unit')]
    public string $paceUnit = 'km';

    public string $requiredPace = '';

    public string $shareUrl = '';

    public function calculate(): void
    {
        $this->valueChanged();
        $this->validateRun(['paceUnit' => $this->unitRules()]);

        $this->requiredPace = PaceCalculator::calculatePace(
            distance: $this->totalMetres(),
            time: $this->totalSeconds(),
            unit: $this->paceUnit
        );
        $this->shareUrl = $this->shareUrlFor('run-tools', ['unit' => $this->paceUnit]);
    }

    public function valueChanged(): void
    {
        $this->reset(['requiredPace', 'shareUrl']);
    }
};
?>

<div>
    <x-aurora.page-header path="~/tools/pace" eyebrow="./pace --calculate"
        description="Enter your target distance and finish time to instantly calculate the running pace you'll need to maintain — in kilometres or miles.">
        <x-slot:title>Pace Calculator</x-slot:title>
    </x-aurora.page-header>

    <section class="px-6 py-14 lg:py-20">
        <div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.15fr_1fr] lg:items-start">
            <div class="aurora-glass rounded-2xl p-6 sm:p-8" data-reveal>
                <fieldset class="space-y-8">
                    <legend class="sr-only">Pace calculator inputs</legend>

                    <x-run-tools.inputs />
                    <x-run-tools.unit-select label="Show pace per" />
                    <x-run-tools.submit>Calculate My Pace</x-run-tools.submit>
                </fieldset>
            </div>

            <x-run-tools.result :ready="$requiredPace !== ''" ready-label="your required pace">
                @if ($requiredPace !== '')
                    <p class="aurora-gradient-text mt-5 text-5xl font-medium tracking-[-0.04em] sm:text-6xl">{{ $requiredPace }}</p>
                    <p class="mt-4 text-sm text-mute">Maintain this pace consistently to hit your target time.</p>
                    <x-run-tools.copy-link :url="$shareUrl" />
                @else
                    <p class="mt-5 font-mono text-5xl text-dim/60 sm:text-6xl">--:--</p>
                    <p class="mt-4 text-sm text-dim">Your pace appears here once you calculate.</p>
                @endif
            </x-run-tools.result>
        </div>

        <x-run-tools.made-by />
    </section>
</div>
