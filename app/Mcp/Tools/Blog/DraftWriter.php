<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use App\Models\Tag;
use Illuminate\Support\Str;

/** Shared rules for writing drafts through MCP, kept in step with the admin blog form. */
class DraftWriter
{
    /**
     * A slug for the title that no other post uses: "my-post", then "my-post-2", "my-post-3"…
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $suffix = 2;

        while (BlogPost::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Trim the tag names, drop blanks and repeats, and make sure each one exists as a Tag.
     *
     * @param  array<int, string>  $names
     * @return list<string>
     */
    public static function tags(array $names): array
    {
        $tags = collect($names)
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $known = Tag::allNames()->all();

        foreach ($tags as $tag) {
            if (! in_array($tag, $known, true)) {
                Tag::createFromName($tag);
            }
        }

        return $tags;
    }
}
