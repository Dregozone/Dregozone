<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Series;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Machine-readable entry points for search engines and feed readers: sitemap, feed and robots.txt.
 */
class SeoController extends Controller
{
    public const CACHE_MINUTES = 10;

    public const FEED_SIZE = 20;

    /** Public pages that aren't blog posts, with how often they tend to change. */
    private const STATIC_PAGES = [
        ['route' => 'home', 'changefreq' => 'weekly', 'priority' => '1.0'],
        ['route' => 'now', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['route' => 'blog', 'changefreq' => 'weekly', 'priority' => '0.9'],
        ['route' => 'projects', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ['route' => 'tools', 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['route' => 'run-tools', 'changefreq' => 'yearly', 'priority' => '0.5'],
        ['route' => 'run-tools.race-time-predictor', 'changefreq' => 'yearly', 'priority' => '0.5'],
        ['route' => 'run-tools.split-planner', 'changefreq' => 'yearly', 'priority' => '0.5'],
        ['route' => 'contact', 'changefreq' => 'yearly', 'priority' => '0.6'],
        ['route' => 'privacy-policy', 'changefreq' => 'yearly', 'priority' => '0.2'],
    ];

    public function sitemap(): Response
    {
        $xml = Cache::remember('seo:sitemap', now()->addMinutes(self::CACHE_MINUTES), function (): string {
            $posts = BlogPost::published()
                ->orderByDesc('published_at')
                ->get(['id', 'slug', 'published_at', 'updated_at', 'content_updated_at']);

            return view('seo.sitemap', [
                'pages' => self::STATIC_PAGES,
                'posts' => $posts,
                'series' => Series::query()->withPublishedPosts()->orderBy('title')->get(['id', 'slug']),
            ])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function feed(): Response
    {
        $xml = Cache::remember('seo:feed', now()->addMinutes(self::CACHE_MINUTES), function (): string {
            $posts = BlogPost::published()
                ->with('image')
                ->orderByDesc('published_at')
                ->take(self::FEED_SIZE)
                ->get();

            return view('seo.feed', ['posts' => $posts])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow:',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
