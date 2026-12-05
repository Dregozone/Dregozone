<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\UserBlogView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Decides whether a request to a blog post counts as a view, and records it when it does.
 *
 * Bots, crawlers, link-preview fetchers, requests without a User-Agent and the admin's own visits
 * are never counted, and each visitor counts at most once per post per window. Visitors are told
 * apart by a hash of their IP address and User-Agent; the raw IP is never stored.
 */
class ViewCounter
{
    public const WINDOW_MINUTES = 30;

    /**
     * Case-insensitive substrings of User-Agents that are not people reading the post.
     *
     * @var list<string>
     */
    public const BOT_PATTERNS = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'facebookexternalhit',
        'facebookcatalog',
        'linkedinbot',
        'slackbot',
        'slack-imgproxy',
        'whatsapp',
        'telegrambot',
        'discordbot',
        'twitterbot',
        'skypeuripreview',
        'embedly',
        'pinterest',
        'redditbot',
        'applebot',
        'bingpreview',
        'headlesschrome',
        'phantomjs',
        'lighthouse',
        'preview',
        'monitor',
        'uptime',
        'curl',
        'wget',
        'python-requests',
        'python-urllib',
        'go-http-client',
        'okhttp',
        'java/',
        'libwww',
        'httpclient',
        'axios',
        'node-fetch',
        'guzzlehttp',
        'feedfetcher',
        'scrapy',
    ];

    public function isBot(?string $userAgent): bool
    {
        $userAgent = mb_strtolower(trim((string) $userAgent));

        if ($userAgent === '') {
            return true;
        }

        foreach (self::BOT_PATTERNS as $pattern) {
            if (str_contains($userAgent, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether this request should count as a view, without recording anything.
     */
    public function shouldCount(Request $request): bool
    {
        if ($request->user()?->isAdmin()) {
            return false;
        }

        return ! $this->isBot($request->userAgent());
    }

    /**
     * Count the view if it should be counted and this visitor hasn't been counted for this post
     * within the window. Returns whether a view was recorded.
     */
    public function record(BlogPost $post, Request $request): bool
    {
        if (! $this->shouldCount($request)) {
            return false;
        }

        // Cache::add only succeeds when the key is absent, so it both checks and claims the window.
        if (! Cache::add($this->cacheKey($post, $request), true, now()->addMinutes(self::WINDOW_MINUTES))) {
            return false;
        }

        $post->increment('views');

        UserBlogView::create([
            'user_id' => $request->user()?->id,
            'blog_post_id' => $post->id,
        ]);

        return true;
    }

    public function visitorHash(Request $request): string
    {
        return hash_hmac('sha256', $request->ip().'|'.$request->userAgent(), (string) config('app.key'));
    }

    private function cacheKey(BlogPost $post, Request $request): string
    {
        return 'blog-view:'.$post->id.':'.$this->visitorHash($request);
    }
}
