<?php

use App\Support\RunTools\SplitPlanner;

test('even splits are all the same', function () {
    $plan = SplitPlanner::plan(distance: 10000, time: 3000);

    expect($plan['averagePace'])->toEqualWithDelta(300, 0.001)
        ->and($plan['firstHalf'])->toEqualWithDelta(1500, 0.001)
        ->and($plan['splits'])->toHaveCount(10)
        ->and($plan['splits'][3]['mark'])->toEqualWithDelta(4, 0.001)
        ->and($plan['splits'][3]['elapsed'])->toEqualWithDelta(1200, 0.001);

    foreach ($plan['splits'] as $split) {
        expect($split['split'])->toEqualWithDelta(300, 0.001);
    }
});

test('a negative split runs the second half faster and still hits the target', function () {
    $plan = SplitPlanner::plan(distance: 10000, time: 3000, secondHalfFasterBy: 2);

    // 3000 s = first + 0.98 × first, so the first half takes 1515.15 s.
    expect($plan['firstHalf'])->toEqualWithDelta(1515.152, 0.001)
        ->and($plan['secondHalf'])->toEqualWithDelta(1484.848, 0.001)
        ->and($plan['splits'][0]['split'])->toEqualWithDelta(303.030, 0.001)
        ->and($plan['splits'][9]['split'])->toEqualWithDelta(296.970, 0.001)
        ->and($plan['splits'][9]['elapsed'])->toEqualWithDelta(3000, 0.001);
});

test('a split across halfway mixes both paces', function () {
    $plan = SplitPlanner::plan(distance: 5000, time: 1500, secondHalfFasterBy: 2);

    expect($plan['splits'][2]['split'])->toEqualWithDelta(300, 0.001);
});

test('the last split covers what is left of the distance', function () {
    $plan = SplitPlanner::plan(distance: 42195, time: 13500);
    $last = end($plan['splits']);

    expect($plan['splits'])->toHaveCount(43)
        ->and($last['mark'])->toEqualWithDelta(42.195, 0.0001)
        ->and($last['length'])->toEqualWithDelta(0.195, 0.0001)
        ->and($last['split'])->toEqualWithDelta(62.389, 0.001)
        ->and($last['elapsed'])->toEqualWithDelta(13500, 0.001);
});

test('splits can be per mile', function () {
    $plan = SplitPlanner::plan(distance: 42195, time: 14400, unit: 'miles');

    expect($plan['averagePace'])->toEqualWithDelta(549.225, 0.001)
        ->and($plan['splits'])->toHaveCount(27)
        ->and(end($plan['splits'])['mark'])->toEqualWithDelta(26.219, 0.001);
});

test('a whole number of miles entered in rounded metres has no sliver of a last split', function (int $metres, int $miles) {
    expect(SplitPlanner::plan($metres, 3600, 'miles')['splits'])->toHaveCount($miles);
})->with([[1609, 1], [8047, 5], [16093, 10], [16094, 10]]);

test('a distance shorter than one unit is a single split', function () {
    $plan = SplitPlanner::plan(distance: 400, time: 90);

    expect($plan['splits'])->toHaveCount(1)
        ->and($plan['splits'][0]['elapsed'])->toEqualWithDelta(90, 0.001);
});

test('it rejects input it cannot plan for', function (int $distance, int $time, string $unit, float $faster) {
    SplitPlanner::plan($distance, $time, $unit, $faster);
})->with([
    'zero distance' => [0, 3000, 'km', 0],
    'negative distance' => [-1, 3000, 'km', 0],
    'zero time' => [10000, 0, 'km', 0],
    'negative time' => [10000, -1, 'km', 0],
    'unknown unit' => [10000, 3000, 'furlongs', 0],
    'slower second half' => [10000, 3000, 'km', -1],
    'second half in no time' => [10000, 3000, 'km', 100],
])->throws(InvalidArgumentException::class);
