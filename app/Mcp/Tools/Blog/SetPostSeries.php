<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Put a post into a series as a given part, move it to another part or series, or take it out (series_id: null). Without series_order it becomes the next part. Works on drafts and published posts; a published post\'s series shows on its public page, so changing one needs confirm: true. Changes nothing else about the post.')]
class SetPostSeries extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'post_id' => ['required', 'integer'],
            'series_id' => ['present', 'nullable', 'integer', 'exists:series,id'],
            'series_order' => ['nullable', 'integer', 'min:1', 'max:999'],
            'confirm' => ['sometimes', 'boolean'],
        ], SeriesPlacement::messages());

        $post = BlogPost::find($validated['post_id']);

        if (! $post) {
            return Response::error('No blog post found with that id.');
        }

        $previousSeriesId = $post->series_id;

        if ($error = SeriesPlacement::apply($post, $validated)) {
            return Response::error($error);
        }

        if ($post->status === 'published' && $post->isDirty(['series_id', 'series_order']) && ! ($validated['confirm'] ?? false)) {
            return Response::error('This post is published, so its series and part number show publicly. Pass confirm: true only if the person asked to change them.');
        }

        $post->save();

        $post->refresh()->load('series');

        return Response::json([
            'post' => PostPresenter::summary($post),
            'series' => $post->series ? SeriesPresenter::full($post->series) : null,
            'left_series_id' => $previousSeriesId !== $post->series_id ? $previousSeriesId : null,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'post_id' => $schema->integer()->description('The post\'s id.')->required(),
            'series_id' => $schema->integer()->nullable()->description('The series to put it in, or null to take it out of its series.')->required(),
            'series_order' => $schema->integer()->description('Its part number in the series, 1 to 999. Default: its current part number in that series, or the next free one.'),
            'confirm' => $schema->boolean()->description('Needed as true only when the post is published: confirms the person asked for this change.'),
        ];
    }
}
