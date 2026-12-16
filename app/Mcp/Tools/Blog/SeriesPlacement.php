<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;

/**
 * Putting a post into a series (or taking it out) over MCP, kept in step with the admin blog form:
 * choosing a series without a part number takes the next free one, and two posts never share a part number.
 */
class SeriesPlacement
{
    /**
     * Validation rules for the optional series fields on a post.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'series_id' => ['sometimes', 'nullable', 'integer', 'exists:series,id'],
            'series_order' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'series_id.exists' => 'No series found with that id. Find ids with list-series, or make one with create-series.',
        ];
    }

    /** The part number after the highest one in the series. */
    public static function nextOrder(int $seriesId, ?int $ignorePostId = null): int
    {
        return (int) BlogPost::query()
            ->where('series_id', $seriesId)
            ->when($ignorePostId, fn ($query) => $query->whereKeyNot($ignorePostId))
            ->max('series_order') + 1;
    }

    /**
     * Apply whichever of series_id and series_order were given to the (unsaved) post. A null series_id
     * takes it out of its series. Returns an error message, or null when the placement is fine.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function apply(BlogPost $post, array $validated): ?string
    {
        $hasSeries = array_key_exists('series_id', $validated);
        $hasOrder = array_key_exists('series_order', $validated) && $validated['series_order'] !== null;

        if (! $hasSeries && ! $hasOrder) {
            return null;
        }

        $seriesId = $hasSeries ? $validated['series_id'] : $post->series_id;

        if ($seriesId === null) {
            if ($hasOrder && ! $hasSeries) {
                return 'This post isn\'t in a series, so it has no part number to change. Give series_id too.';
            }

            $post->series_id = null;
            $post->series_order = null;

            return null;
        }

        $seriesId = (int) $seriesId;

        $order = match (true) {
            $hasOrder => (int) $validated['series_order'],
            $post->series_id === $seriesId && $post->series_order !== null => $post->series_order,
            default => self::nextOrder($seriesId, $post->id),
        };

        $taken = BlogPost::query()
            ->where('series_id', $seriesId)
            ->where('series_order', $order)
            ->when($post->exists, fn ($query) => $query->whereKeyNot($post->id))
            ->first(['id', 'title']);

        if ($taken) {
            return "Part {$order} of this series is already \"{$taken->title}\" (id {$taken->id}). Choose another part number, or use reorder-series.";
        }

        $post->series_id = $seriesId;
        $post->series_order = $order;

        return null;
    }
}
