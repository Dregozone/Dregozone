<?php

namespace App\Support\RunTools;

use InvalidArgumentException;

/**
 * Splits a target time into per-kilometre or per-mile times, run evenly or with a faster second half.
 */
class SplitPlanner
{
    /** Metres in each supported unit. */
    private const array UNITS = [
        'km' => 1000.0,
        'miles' => 1609.344,
    ];

    /**
     * A plan whose splits add up to the target time. Times are in seconds, distances in metres.
     *
     * The second half of the distance takes the given percentage less time than the first. The last
     * split is shorter than the others when the distance isn't a whole number of units.
     *
     * @return array{
     *     averagePace: float,
     *     firstHalf: float,
     *     secondHalf: float,
     *     splits: list<array{mark: float, length: float, split: float, elapsed: float}>,
     * } Pace is in seconds per unit; mark (the distance covered so far) and length are in units.
     *
     * @throws InvalidArgumentException If an input is out of range or the unit is unsupported.
     */
    public static function plan(int $distance, int $time, string $unit = 'km', float $secondHalfFasterBy = 0): array
    {
        if ($distance <= 0) {
            throw new InvalidArgumentException('Distance must be greater than zero.');
        }

        if ($time <= 0) {
            throw new InvalidArgumentException('Time must be greater than zero.');
        }

        if ($secondHalfFasterBy < 0 || $secondHalfFasterBy >= 100) {
            throw new InvalidArgumentException('The second half must be from 0% to less than 100% faster.');
        }

        $unitLength = self::UNITS[$unit]
            ?? throw new InvalidArgumentException("Unsupported unit. Only 'km' and 'miles' are supported.");

        $firstHalf = $time / (2 - $secondHalfFasterBy / 100);
        $secondHalf = $time - $firstHalf;
        $halfway = $distance / 2;

        $elapsedAt = fn (float $metres): float => $metres <= $halfway
            ? $firstHalf * $metres / $halfway
            : $firstHalf + $secondHalf * ($metres - $halfway) / $halfway;

        // Distances are whole metres and miles aren't, so a remainder under a metre is rounding
        // (10 miles entered as 16,094 m): it joins the last split rather than getting its own.
        $count = max(1, (int) ceil(($distance - 1) / $unitLength));

        $splits = [];
        $previousMark = 0.0;
        $previousElapsed = 0.0;

        for ($number = 1; $number <= $count; $number++) {
            $mark = $number === $count ? (float) $distance : $number * $unitLength;
            $elapsed = $elapsedAt($mark);

            $splits[] = [
                'mark' => $mark / $unitLength,
                'length' => ($mark - $previousMark) / $unitLength,
                'split' => $elapsed - $previousElapsed,
                'elapsed' => $elapsed,
            ];

            $previousMark = $mark;
            $previousElapsed = $elapsed;
        }

        return [
            'averagePace' => $time / ($distance / $unitLength),
            'firstHalf' => $firstHalf,
            'secondHalf' => $secondHalf,
            'splits' => $splits,
        ];
    }
}
