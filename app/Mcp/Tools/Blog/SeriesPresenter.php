<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use App\Models\Series;

/** How a blog series is described to an MCP client. */
class SeriesPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Series $series): array
    {
        $parts = $series->relationLoaded('posts') ? $series->posts : $series->posts()->get();
        $liveParts = $parts->filter(fn (BlogPost $post) => self::isLive($post));

        return [
            'id' => $series->id,
            'title' => $series->title,
            'slug' => $series->slug,
            'description' => $series->description,
            'post_count' => $parts->count(),
            'published_post_count' => $liveParts->count(),
            'admin_url' => route('admin.series.edit', $series->id),
            'public_url' => $liveParts->isNotEmpty() ? route('blog.series', $series) : null,
        ];
    }

    /**
     * The summary plus every part in reading order, published or not.
     *
     * @return array<string, mixed>
     */
    public static function full(Series $series): array
    {
        $series->load('posts');

        return [
            ...self::summary($series),
            'posts' => $series->posts->map(fn (BlogPost $post) => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'status' => $post->status,
                'series_order' => $post->series_order,
                'published_at' => $post->published_at?->toIso8601String(),
                'live' => self::isLive($post),
            ])->values()->all(),
        ];
    }

    /** Published and past its publish date, the same test as BlogPost::scopePublished. */
    private static function isLive(BlogPost $post): bool
    {
        return $post->status === 'published' && $post->published_at !== null && $post->published_at->lte(now());
    }
}
