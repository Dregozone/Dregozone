<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use App\Models\UploadedImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Set a draft\'s header image to an image from the admin image library (find ids with list-library-images). Works on drafts and scheduled posts that aren\'t live yet.')]
class AttachHeaderImage extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'post_id' => ['required', 'integer'],
            'image_id' => ['required', 'integer'],
        ]);

        $post = BlogPost::find($validated['post_id']);

        if (! $post) {
            return Response::error('No blog post found with that id.');
        }

        if ($post->isLive()) {
            return Response::error('This post is live. Only drafts and scheduled posts can be changed with this tool: edit live posts in the admin.');
        }

        $image = UploadedImage::library()->find($validated['image_id']);

        if (! $image) {
            return Response::error('No image with that id in the image library.');
        }

        $post->image_id = $image->id;
        $post->save();

        return Response::json(PostPresenter::full($post->refresh()));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'post_id' => $schema->integer()->description('The draft\'s id.')->required(),
            'image_id' => $schema->integer()->description('The library image\'s id.')->required(),
        ];
    }
}
