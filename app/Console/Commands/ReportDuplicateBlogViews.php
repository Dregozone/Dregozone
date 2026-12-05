<?php

namespace App\Console\Commands;

use App\Models\UserBlogView;
use App\Support\ViewCounter;
use Illuminate\Console\Command;

/**
 * Reports (never deletes) how many existing user_blog_views rows look like repeats: a row for the
 * same post and the same signed-in user within the view window of that user's previous row.
 *
 * Guest rows carry no visitor identity, so for guests the report can only count rows that came
 * within the window of another guest view of the same post. That number is an upper bound.
 */
class ReportDuplicateBlogViews extends Command
{
    protected $signature = 'blog:report-duplicate-views {--minutes= : Window in minutes (default: the live view window)}';

    protected $description = 'Report how many recorded blog views look like repeats within the view window (reports only, deletes nothing)';

    public function handle(): int
    {
        $minutes = (int) ($this->option('minutes') ?: ViewCounter::WINDOW_MINUTES);
        $window = $minutes * 60;

        $total = 0;
        $userRepeats = 0;
        $guestRepeats = 0;

        /** @var array<string, int> $lastSeen timestamp of the previous row per post and user */
        $lastSeen = [];

        UserBlogView::query()
            ->orderBy('created_at')
            ->orderBy('id')
            ->select(['id', 'user_id', 'blog_post_id', 'created_at'])
            ->lazy()
            ->each(function (UserBlogView $view) use (&$total, &$userRepeats, &$guestRepeats, &$lastSeen, $window) {
                $total++;

                $key = $view->blog_post_id.':'.($view->user_id ?? 'guest');
                $at = $view->created_at?->getTimestamp() ?? 0;

                if (isset($lastSeen[$key]) && $at - $lastSeen[$key] < $window) {
                    $view->user_id === null ? $guestRepeats++ : $userRepeats++;
                }

                $lastSeen[$key] = $at;
            });

        $this->info("Blog views recorded: {$total}");
        $this->line("Window: {$minutes} minutes");
        $this->table(['Kind', 'Rows'], [
            ['Signed-in repeats (same user and post within the window)', $userRepeats],
            ['Guest views within the window of another guest view of the same post (upper bound)', $guestRepeats],
        ]);
        $this->comment('Nothing was changed.');

        return self::SUCCESS;
    }
}
