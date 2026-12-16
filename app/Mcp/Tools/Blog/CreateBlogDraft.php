<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a new blog post as a draft. It is never published by this tool: use publish-blog-post for that. Content is raw HTML, rendered inside the site\'s prose styles. Give series_id to make it the next part of a series.')]
class CreateBlogDraft extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'content' => ['required', 'string'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'min:1', 'max:100'],
            ...SeriesPlacement::rules(),
        ], SeriesPlacement::messages());

        $post = new BlogPost;
        $post->title = $validated['title'];
        $post->slug = DraftWriter::uniqueSlug($validated['title']);
        $post->excerpt = $validated['excerpt'] ?? '';
        $post->content = $validated['content'];
        $post->tags = DraftWriter::tags($validated['tags'] ?? []);
        $post->status = 'draft';
        $post->published_at = null;

        if ($error = SeriesPlacement::apply($post, $validated)) {
            return Response::error($error);
        }

        $post->save();

        return Response::json(PostPresenter::full($post->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The post title (3 to 255 characters).')->required(),
            'content' => $schema->string()->description('The post body as HTML.')->required(),
            'excerpt' => $schema->string()->description('A short summary shown in lists and link previews (up to 500 characters). Needed, at 10 characters or more, before publishing.'),
            'tags' => $schema->array()->items($schema->string())->description('Tag names. New tags are created.'),
            'series_id' => $schema->integer()->description('A series to put the draft in (find ids with list-series).'),
            'series_order' => $schema->integer()->description('Its part number in the series, 1 to 999. Default: the next free one.'),
        ];
    }
}
