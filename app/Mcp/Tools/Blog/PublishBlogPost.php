<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Publish a draft now, making it public on the blog. Only call this when the person has explicitly asked to publish this post, and pass confirm: true. It only turns a draft into a published post; it changes nothing else and can\'t unpublish.')]
class PublishBlogPost extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'confirm' => ['required', 'accepted'],
        ], [
            'confirm.required' => 'Publishing needs confirm: true, given only when the person has asked to publish this post.',
            'confirm.accepted' => 'Publishing needs confirm: true, given only when the person has asked to publish this post.',
        ]);

        $post = BlogPost::find($validated['id']);

        if (! $post) {
            return Response::error('No blog post found with that id.');
        }

        if ($post->status !== 'draft') {
            return Response::error('This post is already published.');
        }

        $missing = collect([
            'a title' => mb_strlen(trim((string) $post->title)) < 3,
            'an excerpt of at least 10 characters' => mb_strlen(trim((string) $post->excerpt)) < 10,
            'some content' => blank(trim(strip_tags((string) $post->content, '<img><video><iframe>'))),
        ])->filter()->keys();

        if ($missing->isNotEmpty()) {
            return Response::error('This draft can\'t be published yet: it needs '.$missing->join(', ', ' and ').'.');
        }

        $post->status = 'published';
        $post->published_at = now();
        $post->save();

        return Response::json(PostPresenter::full($post->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The draft\'s id.')->required(),
            'confirm' => $schema->boolean()->description('Must be true: confirms the person asked to publish this post now.')->required(),
        ];
    }
}
