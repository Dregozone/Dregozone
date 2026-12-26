<?php

use App\Livewire\Concerns\HasRunInputs;
use App\Support\RunTools\Duration;
use App\Support\RunTools\RaceTimePredictor;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('components.layouts.main', ['description' => 'Free race time predictor: enter a recent run or race result to estimate your 5K, 10K, half marathon and marathon times with Riegel\'s formula.'])] #[Title('Race Time Predictor')] class extends Component
{
    use HasRunInputs;

    /** @var array<string, string> Predicted times by race name. */
    public array $predictions = [];

    public string $shareUrl = '';

    public function calculate(): void
    {
        $this->valueChanged();
        $this->validateRun();

        $this->predictions = array_map(
            Duration::format(...),
            RaceTimePredictor::predictRaces($this->totalMetres(), $this->totalSeconds()),
        );
        $this->shareUrl = $this->shareUrlFor('run-tools.race-time-predictor');
    }

    public function valueChanged(): void
    {
        $this->reset(['predictions', 'shareUrl']);
    }
};
?>

<div>
    <x-aurora.page-header path="~/tools/predict" eyebrow="./predict --from-recent-race"
        description="Enter a recent result to estimate what you could run over 5K, 10K, a half marathon and a marathon.">
        <x-slot:title>Race Time Predictor</x-slot:title>
    </x-aurora.page-header>

    <section class="px-6 py-14 lg:py-20">
        <div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.15fr_1fr] lg:items-start">
            <div class="aurora-glass rounded-2xl p-6 sm:p-8" data-reveal>
                <fieldset class="space-y-8">
                    <legend class="sr-only">Your recent result</legend>

                    <x-run-tools.inputs distance-hint="The distance you ran, e.g. 10 km | half marathon = 21 km + 97 m" time-hint="The time it took, e.g. 50 min + 0 sec" />
                    <x-run-tools.submit>Predict My Times</x-run-tools.submit>
                </fieldset>
            </div>

            <x-run-tools.result :ready="$predictions !== []" ready-label="your estimated times">
                @if ($predictions !== [])
                    <dl class="mt-5 divide-y divide-edge">
                        @foreach ($predictions as $race => $time)
                            <div class="flex items-baseline justify-between gap-4 py-3">
                                <dt class="text-sm text-mute">{{ $race }}</dt>
                                <dd class="aurora-gradient-text text-3xl font-medium tabular-nums tracking-[-0.03em]">{{ $time }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="mt-5 font-mono text-5xl text-dim/60 sm:text-6xl">--:--</p>
                @endif
                <p class="mt-4 text-sm leading-relaxed text-mute">These are estimates, not promises. They come from Riegel's formula, which assumes you've trained for the distance, and get rougher the further a race is from the one you entered.</p>
                @if ($predictions !== [])
                    <x-run-tools.copy-link :url="$shareUrl" />
                @endif
            </x-run-tools.result>
        </div>

        <x-run-tools.made-by />
    </section>
</div>
