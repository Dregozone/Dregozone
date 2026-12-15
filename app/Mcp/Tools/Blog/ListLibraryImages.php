<?php

namespace App\Mcp\Tools\Blog;

use App\Models\UploadedImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List images in the admin image library (id and name, newest first), to choose a header image for attach-header-image. Optionally search by name.')]
class ListLibraryImages extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $images = UploadedImage::library()
            ->when($validated['search'] ?? null, fn ($query, $term) => $query->search($term))
            ->latest()
            ->latest('id')
            ->limit($validated['limit'] ?? 50)
            ->get(['id', 'name', 'created_at']);

        return Response::json([
            'images' => $images->map(fn (UploadedImage $image) => [
                'id' => $image->id,
                'name' => $image->name,
                'created_at' => $image->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Only images whose name contains this.'),
            'limit' => $schema->integer()->description('Most images to return, 1 to 200. Default: 50.'),
        ];
    }
}
