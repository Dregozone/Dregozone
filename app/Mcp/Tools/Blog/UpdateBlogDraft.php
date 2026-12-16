<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Change a draft\'s title, excerpt, content, tags or series. Only the fields given change; content and tags are replaced whole. Works on drafts and scheduled posts that aren\'t live yet, and never changes when (or whether) a post is published: use publish-blog-post and unschedule-blog-post for that.')]
class UpdateBlogDraft extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'min:3', 'max:255'],
            'content' => ['sometimes', 'string'],
            'excerpt' => ['sometimes', 'nullable', 'string', 'max:500'],
            'tags' => ['sometimes', 'nullable', 'array'],
            'tags.*' => ['string', 'min:1', 'max:100'],
            ...SeriesPlacement::rules(),
            'status' => ['prohibited'],
            'published_at' => ['prohibited'],
        ], [
            ...SeriesPlacement::messages(),
            'status.prohibited' => 'Status can\'t be changed here. Use publish-blog-post to publish a draft.',
            'published_at.prohibited' => 'The publish date can\'t be changed here. Use publish-blog-post to publish a draft.',
        ]);

        $post = BlogPost::find($validated['id']);

        if (! $post) {
            return Response::error('No blog post found with that id.');
        }

        if ($post->isLive()) {
            return Response::error('This post is live. Only drafts and scheduled posts can be changed with this tool: edit live posts in the admin.');
        }

        if (array_key_exists('title', $validated)) {
            $post->title = $validated['title'];
            $post->slug = DraftWriter::uniqueSlug($validated['title'], $post->id);
        }

        if (array_key_exists('excerpt', $validated)) {
            $post->excerpt = $validated['excerpt'] ?? '';
        }

        if (array_key_exists('content', $validated)) {
            $post->content = $validated['content'];
        }

        if (array_key_exists('tags', $validated)) {
            $post->tags = DraftWriter::tags($validated['tags'] ?? []);
        }

        if ($error = SeriesPlacement::apply($post, $validated)) {
            return Response::error($error);
        }

        if ($post->isDirty(['title', 'content'])) {
            $post->content_updated_at = now();
        }

        $post->save();

        return Response::json(PostPresenter::full($post->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The draft\'s id.')->required(),
            'title' => $schema->string()->description('New title (3 to 255 characters). The slug follows it.'),
            'excerpt' => $schema->string()->description('New excerpt (up to 500 characters).'),
            'content' => $schema->string()->description('New body as HTML, replacing the old one whole.'),
            'tags' => $schema->array()->items($schema->string())->description('New tag names, replacing the old ones. New tags are created.'),
            'series_id' => $schema->integer()->nullable()->description('A series to put the draft in, or null to take it out of its series.'),
            'series_order' => $schema->integer()->description('Its part number in the series, 1 to 999. Default: its current one, or the next free one in a new series.'),
        ];
    }
}
