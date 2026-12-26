<?php

namespace App\Support\RunTools;

use InvalidArgumentException;

/**
 * Estimates race times from one recent result with Riegel's formula: T2 = T1 × (D2 ÷ D1)^1.06.
 */
class RaceTimePredictor
{
    private const float FATIGUE_EXPONENT = 1.06;

    /** Standard race distances, in metres. */
    public const array RACES = [
        '5K' => 5000.0,
        '10K' => 10000.0,
        'Half marathon' => 21097.5,
        'Marathon' => 42195.0,
    ];

    /**
     * Predicted time in seconds over the target distance.
     *
     * @param  float  $distance  Distance already raced, in metres.
     * @param  float  $time  Time it took, in seconds.
     * @param  float  $targetDistance  Distance to predict, in metres.
     *
     * @throws InvalidArgumentException If a distance or the time isn't greater than zero.
     */
    public static function predict(float $distance, float $time, float $targetDistance): float
    {
        if ($distance <= 0 || $targetDistance <= 0) {
            throw new InvalidArgumentException('Distance must be greater than zero.');
        }

        if ($time <= 0) {
            throw new InvalidArgumentException('Time must be greater than zero.');
        }

        return $time * ($targetDistance / $distance) ** self::FATIGUE_EXPONENT;
    }

    /**
     * Predicted times in seconds for every standard race, keyed by race name.
     *
     * @return array<string, float>
     */
    public static function predictRaces(float $distance, float $time): array
    {
        return array_map(
            fn (float $raceDistance): float => self::predict($distance, $time, $raceDistance),
            self::RACES,
        );
    }
}
