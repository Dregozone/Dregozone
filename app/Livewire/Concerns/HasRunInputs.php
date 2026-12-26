<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

/**
 * The distance and time inputs shared by the running tools. They live in the query string, so a
 * link carries its result: opening one calculates straight away.
 */
trait HasRunInputs
{
    /** Long enough for any race, short enough to keep a split table to a sensible size. */
    private const int MAX_METRES = 500_000;

    #[Url(as: 'km')]
    public int|string|null $distanceKm = 0;

    #[Url(as: 'm')]
    public int|string|null $distanceM = 0;

    #[Url(as: 'h')]
    public int|string|null $timeHours = 0;

    #[Url(as: 'min')]
    public int|string|null $timeMinutes = 0;

    #[Url(as: 's')]
    public int|string|null $timeSecs = 0;

    /** Works out the result from the inputs, throwing a ValidationException when they aren't usable. */
    abstract public function calculate(): void;

    /** Clears the result, as it no longer matches the inputs. */
    abstract public function valueChanged(): void;

    public function mount(): void
    {
        if (! $this->distanceKm && ! $this->distanceM && ! $this->timeHours && ! $this->timeMinutes && ! $this->timeSecs) {
            return;
        }

        // A mistyped link still opens the page, with what's wrong shown beside the inputs.
        try {
            $this->calculate();
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());
        }
    }

    /**
     * @param  array<string, list<mixed>>  $extraRules  Rules for the tool's own inputs, by property.
     *
     * @throws ValidationException
     */
    protected function validateRun(array $extraRules = []): void
    {
        $number = ['nullable', 'integer', 'min:0', 'max:1000000'];

        $rules = [
            'distanceKm' => $number,
            'distanceM' => $number,
            'timeHours' => $number,
            'timeMinutes' => $number,
            'timeSecs' => $number,
            ...$extraRules,
        ];

        $this->resetValidation();

        Validator::make($this->only(array_keys($rules)), $rules, [
            'integer' => 'Use whole numbers only.',
            'min' => 'This can\'t be negative.',
            'max' => 'That number is too big.',
            'in' => 'Choose one of the options.',
        ])->after(function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->totalMetres() === 0) {
                $validator->errors()->add('distanceKm', 'Enter a distance greater than zero.');
            } elseif ($this->totalMetres() > self::MAX_METRES) {
                $validator->errors()->add('distanceKm', 'Enter a distance of 500 km or less.');
            }

            if ($this->totalSeconds() === 0) {
                $validator->errors()->add('timeHours', 'Enter a time greater than zero.');
            }
        })->validate();
    }

    /** @return list<mixed> */
    protected function unitRules(): array
    {
        return ['required', Rule::in(['km', 'miles'])];
    }

    protected function totalMetres(): int
    {
        return (int) $this->distanceKm * 1000 + (int) $this->distanceM;
    }

    protected function totalSeconds(): int
    {
        return (int) $this->timeHours * 3600 + (int) $this->timeMinutes * 60 + (int) $this->timeSecs;
    }

    /**
     * The link that opens this page with the same inputs, and so the same result.
     *
     * @param  array<string, int|string|null>  $extra  The tool's own query parameters.
     */
    protected function shareUrlFor(string $route, array $extra = []): string
    {
        return route($route, [
            'km' => (int) $this->distanceKm,
            'm' => (int) $this->distanceM,
            'h' => (int) $this->timeHours,
            'min' => (int) $this->timeMinutes,
            's' => (int) $this->timeSecs,
            ...$extra,
        ]);
    }
}
