<?php

namespace App\Support;

use App\Models\BlogPost;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * How fresh the site is: days since the last post went live and since /now was updated, and how
 * many posts are waiting (scheduled or draft). Shared by the daily stats API and the admin blog list.
 */
class Freshness
{
    private const TIMEZONE = 'Europe/London';

    /**
     * @return array{days_since_last_post: ?int, scheduled_posts: int, draft_posts: int, days_since_now_updated: ?int}
     */
    public static function summary(): array
    {
        return [
            'days_since_last_post' => self::daysSince(self::lastPostAt()),
            'scheduled_posts' => BlogPost::query()->scheduled()->count(),
            'draft_posts' => BlogPost::query()->where('status', 'draft')->count(),
            'days_since_now_updated' => self::daysSince(NowContent::lastUpdatedAt()),
        ];
    }

    /** When the most recent post that is already live went live. */
    public static function lastPostAt(): ?CarbonInterface
    {
        $latest = BlogPost::query()->published()->max('published_at');

        return $latest ? Carbon::parse($latest) : null;
    }

    /** Whole calendar days (London time) from the given moment to today; null when there is none. */
    public static function daysSince(?CarbonInterface $moment): ?int
    {
        if (! $moment) {
            return null;
        }

        $then = $moment->copy()->timezone(self::TIMEZONE)->startOfDay();
        $today = Carbon::now(self::TIMEZONE)->startOfDay();

        return max(0, (int) $then->diffInDays($today));
    }
}
