<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use App\Models\Series;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Set a series\' reading order: give every one of its post ids in the new order and they become parts 1, 2, 3… If that renumbers a published post, pass confirm: true, given only when the person asked for the new order.')]
class ReorderSeries extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'series_id' => ['required', 'integer'],
            'post_ids' => ['required', 'array', 'min:1'],
            'post_ids.*' => ['integer', 'distinct'],
            'confirm' => ['sometimes', 'boolean'],
        ]);

        $series = Series::find($validated['series_id']);

        if (! $series) {
            return Response::error('No series found with that id.');
        }

        $posts = $series->posts()->get(['id', 'title', 'status', 'series_id', 'series_order'])->keyBy('id');
        $order = array_map('intval', $validated['post_ids']);

        $missing = $posts->keys()->diff($order);
        $strangers = collect($order)->diff($posts->keys());

        if ($missing->isNotEmpty() || $strangers->isNotEmpty()) {
            return Response::error(collect([
                'Give every post in the series, and only those.',
                $missing->isNotEmpty() ? 'Missing: '.$missing->join(', ').'.' : null,
                $strangers->isNotEmpty() ? 'Not in this series: '.$strangers->join(', ').' (add them with set-post-series first).' : null,
            ])->filter()->join(' '));
        }

        $renumbersLivePost = collect($order)->contains(
            fn (int $id, int $index) => $posts[$id]->status === 'published' && $posts[$id]->series_order !== $index + 1
        );

        if ($renumbersLivePost && ! ($validated['confirm'] ?? false)) {
            return Response::error('This renumbers a published post, which changes the series\' public reading order. Pass confirm: true only if the person asked for this order.');
        }

        DB::transaction(function () use ($order) {
            foreach ($order as $index => $id) {
                BlogPost::whereKey($id)->update(['series_order' => $index + 1]);
            }
        });

        return Response::json(SeriesPresenter::full($series));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'series_id' => $schema->integer()->description('The series id.')->required(),
            'post_ids' => $schema->array()->items($schema->integer())->description('Every post id in the series, in the new reading order.')->required(),
            'confirm' => $schema->boolean()->description('Needed as true only when a published post gets a new part number.'),
        ];
    }
}
