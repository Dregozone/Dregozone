<?php

namespace App\Support\RunTools;

/**
 * Race times and splits as runners write them.
 */
class Duration
{
    /** To the nearest second: "4:05", or "1:23:45" from an hour up. */
    public static function format(float $seconds): string
    {
        $total = (int) round($seconds);
        $hours = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $total % 60)
            : sprintf('%d:%02d', $minutes, $total % 60);
    }
}
