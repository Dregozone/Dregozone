<?php

namespace App\Support;

use App\Models\BlogPost;

/**
 * Where the "Made by Anders" line on each tool page leads: the post or project set in
 * config/tools.php, or the latest published post when none is set.
 */
class ToolFooterLink
{
    /**
     * @return array{label: string, url: string}|null Null when nothing is set and there are no posts.
     */
    public static function resolve(): ?array
    {
        $label = config('tools.footer_link.label');
        $url = config('tools.footer_link.url');

        if (filled($label) && filled($url)) {
            return ['label' => $label, 'url' => $url];
        }

        $post = BlogPost::query()->published()->latest('published_at')->first(['title', 'slug']);

        return $post ? ['label' => $post->title, 'url' => route('blog.post', $post)] : null;
    }
}
