<?php

use App\Support\RunTools\Duration;
use App\Support\RunTools\RaceTimePredictor;

test('it predicts the standard races with Riegel\'s formula', function (float $distance, float $time, array $expected) {
    $predictions = array_map(Duration::format(...), RaceTimePredictor::predictRaces($distance, $time));

    expect($predictions)->toBe($expected);
})->with([
    '10K in 50:00' => [10000, 3000, ['5K' => '23:59', '10K' => '50:00', 'Half marathon' => '1:50:19', 'Marathon' => '3:50:01']],
    '5K in 20:00' => [5000, 1200, ['5K' => '20:00', '10K' => '41:42', 'Half marathon' => '1:32:00', 'Marathon' => '3:11:49']],
]);

test('it rejects distances and times that are not above zero', function (float $distance, float $time, float $target) {
    RaceTimePredictor::predict($distance, $time, $target);
})->with([
    'zero distance' => [0, 3000, 5000],
    'negative distance' => [-10, 3000, 5000],
    'zero time' => [10000, 0, 5000],
    'negative time' => [10000, -1, 5000],
    'zero target' => [10000, 3000, 0],
])->throws(InvalidArgumentException::class);
