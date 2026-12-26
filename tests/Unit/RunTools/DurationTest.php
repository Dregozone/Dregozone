<?php

use App\Support\RunTools\Duration;

test('durations read as race times', function (float $seconds, string $expected) {
    expect(Duration::format($seconds))->toBe($expected);
})->with([
    'under a minute' => [42.2, '0:42'],
    'minutes' => [245.0, '4:05'],
    'rounds up to a whole minute' => [299.67, '5:00'],
    'rounds up to a whole hour' => [3599.6, '1:00:00'],
    'hours' => [13800.6, '3:50:01'],
]);
