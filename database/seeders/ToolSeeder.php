<?php

namespace Database\Seeders;

use App\Models\Tool;
use Illuminate\Database\Seeder;

class ToolSeeder extends Seeder
{
    /**
     * Seed the tools table with initial data.
     */
    public function run(): void
    {
        Tool::firstOrCreate(
            ['url' => '/run-tools'],
            [
                'title' => 'Running Pace Calculator',
                'description' => 'Calculate the running pace you need to maintain to cover any distance within your target finish time. Supports kilometres and miles.',
                'order' => 1,
            ]
        );

        Tool::firstOrCreate(
            ['url' => '/run-tools/race-time-predictor'],
            [
                'title' => 'Race Time Predictor',
                'description' => 'Estimate your 5K, 10K, half marathon and marathon times from one recent result, using Riegel\'s formula.',
                'order' => 2,
            ]
        );

        Tool::firstOrCreate(
            ['url' => '/run-tools/split-planner'],
            [
                'title' => 'Split Planner',
                'description' => 'Turn a target time and distance into a table of even or negative splits, for every kilometre or mile.',
                'order' => 3,
            ]
        );
    }
}
