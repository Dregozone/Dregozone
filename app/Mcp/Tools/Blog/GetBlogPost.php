<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Read one blog post by id or slug: its full HTML content, excerpt, tags, status, header image and preview link.')]
class GetBlogPost extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required_without:slug', 'nullable', 'integer'],
            'slug' => ['required_without:id', 'nullable', 'string'],
        ]);

        $post = BlogPost::query()
            ->with('image:id,name')
            ->when($validated['id'] ?? null, fn ($query, $id) => $query->whereKey($id))
            ->when(! isset($validated['id']), fn ($query) => $query->where('slug', $validated['slug']))
            ->first();

        if (! $post) {
            return Response::error('No blog post found with that id or slug.');
        }

        return Response::json(PostPresenter::full($post));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The post id. Give this or slug.'),
            'slug' => $schema->string()->description('The post slug. Give this or id.'),
        ];
    }
}
