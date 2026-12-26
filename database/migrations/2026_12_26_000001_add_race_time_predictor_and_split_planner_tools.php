<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var list<array{title: string, description: string, url: string}> */
    private const array TOOLS = [
        [
            'title' => 'Race Time Predictor',
            'description' => 'Estimate your 5K, 10K, half marathon and marathon times from one recent result, using Riegel\'s formula.',
            'url' => '/run-tools/race-time-predictor',
        ],
        [
            'title' => 'Split Planner',
            'description' => 'Turn a target time and distance into a table of even or negative splits, for every kilometre or mile.',
            'url' => '/run-tools/split-planner',
        ],
    ];

    /**
     * List the new tools after the existing ones, skipping any already added.
     * A fresh database with no tools is left empty, as the seeders fill it.
     */
    public function up(): void
    {
        if (DB::table('tools')->doesntExist()) {
            return;
        }

        $order = (int) DB::table('tools')->max('order');

        foreach (self::TOOLS as $tool) {
            if (DB::table('tools')->where('url', $tool['url'])->exists()) {
                continue;
            }

            DB::table('tools')->insert([
                ...$tool,
                'order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Remove the tools added by this migration.
     */
    public function down(): void
    {
        DB::table('tools')->whereIn('url', array_column(self::TOOLS, 'url'))->delete();
    }
};
