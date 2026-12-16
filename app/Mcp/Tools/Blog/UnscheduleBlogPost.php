<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Take a scheduled post back to a draft before it goes live, so it won\'t publish. Refuses a post that is already live (posts can\'t be unpublished here).')]
class UnscheduleBlogPost extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
        ]);

        $post = BlogPost::find($validated['id']);

        if (! $post) {
            return Response::error('No blog post found with that id.');
        }

        if ($post->isLive()) {
            return Response::error('This post is already live, so it can\'t be unscheduled. Live posts can only be unpublished in the admin.');
        }

        $post->status = 'draft';
        $post->published_at = null;
        $post->save();

        return Response::json(PostPresenter::full($post->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The scheduled post\'s id.')->required(),
        ];
    }
}
