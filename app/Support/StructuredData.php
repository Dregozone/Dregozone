<?php

namespace App\Support;

use App\Models\BlogPost;
use Illuminate\Support\Str;

/**
 * schema.org JSON-LD for the pages that have it, passed to the main layout as `jsonLd`.
 */
class StructuredData
{
    public const AUTHOR_NAME = 'Anders Learmonth';

    /** Profiles linked from the site (see components/aurora/social-links). */
    public const SAME_AS = [
        'https://www.linkedin.com/in/andreas-learmonth-982318a1/',
        'https://github.com/Dregozone',
    ];

    /** @return array<string, mixed> */
    public static function person(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => self::AUTHOR_NAME,
            'url' => route('home'),
            'jobTitle' => 'Senior full-stack engineer',
            'sameAs' => self::SAME_AS,
        ];
    }

    /** @return array<string, mixed> */
    public static function blogPost(BlogPost $post): array
    {
        $url = route('blog.post', $post);
        $image = $post->socialCardUrl();

        $posting = array_filter([
            '@type' => 'BlogPosting',
            '@id' => $url.'#post',
            'mainEntityOfPage' => $url,
            'url' => $url,
            'headline' => Str::limit($post->title, 110, ''),
            'description' => $post->excerpt ?: Str::limit(strip_tags((string) $post->content), 180),
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => ($post->content_updated_at ?? $post->updated_at ?? $post->published_at)?->toIso8601String(),
            'image' => $image ?? asset('images/social/card.jpg'),
            'keywords' => $post->tags ? implode(', ', $post->tags) : null,
            'author' => [
                '@type' => 'Person',
                'name' => self::AUTHOR_NAME,
                'url' => route('home'),
            ],
        ], fn ($value) => $value !== null);

        $breadcrumbs = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => route('blog')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => $url],
            ],
        ];

        return [
            '@context' => 'https://schema.org',
            '@graph' => [$posting, $breadcrumbs],
        ];
    }
}
