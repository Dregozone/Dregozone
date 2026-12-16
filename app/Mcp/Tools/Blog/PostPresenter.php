<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;

/** How a blog post is described to an MCP client. */
class PostPresenter
{
    /**
     * @return array{id: int, title: string, slug: string, status: string, published_at: ?string, updated_at: ?string, series_id: ?int, series_order: ?int, live: bool, scheduled: bool}
     */
    public static function summary(BlogPost $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status,
            'published_at' => $post->published_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
            'series_id' => $post->series_id,
            'series_order' => $post->series_order,
            'live' => $post->isLive(),
            'scheduled' => $post->status === 'published' && ! $post->isLive(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function full(BlogPost $post): array
    {
        return [
            ...self::summary($post),
            'excerpt' => $post->excerpt,
            'tags' => $post->tags ?? [],
            'header_image_id' => $post->image_id,
            'header_image_name' => $post->image?->name,
            'series_title' => $post->series?->title,
            'content' => $post->content,
            'preview_url' => route('admin.blog.preview', $post->id),
            'public_url' => $post->status === 'published' ? route('blog.post', $post) : null,
            'goes_live_at_uk' => $post->status === 'published' && ! $post->isLive() ? $post->published_at?->setTimezone(PublishBlogPost::TIMEZONE)->format('D j M Y, H:i T') : null,
        ];
    }
}
