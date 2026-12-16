<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List blog posts, most recently changed first: id, title, slug, status and publish date. Optionally only drafts or only published posts, or only one series\' posts (then in reading order).')]
class ListBlogPosts extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:draft,published,all'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
            'series_id' => ['nullable', 'integer'],
        ]);

        $status = $validated['status'] ?? 'all';

        $posts = BlogPost::query()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when(
                $validated['series_id'] ?? null,
                fn ($query, $seriesId) => $query->where('series_id', $seriesId)->orderInSeries(),
                fn ($query) => $query->latest('updated_at')->latest('id'),
            )
            ->limit($validated['limit'] ?? 50)
            ->get(['id', 'title', 'slug', 'status', 'published_at', 'updated_at', 'series_id', 'series_order']);

        return Response::json([
            'posts' => $posts->map(PostPresenter::summary(...))->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(['draft', 'published', 'all'])->description('Which posts to list. Default: all.'),
            'limit' => $schema->integer()->description('Most posts to return, 1 to 200. Default: 50.'),
            'series_id' => $schema->integer()->description('Only posts in this series, in reading order.'),
        ];
    }
}
