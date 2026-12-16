<?php

namespace App\Mcp\Tools\Blog;

use App\Models\Series;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Create a blog series (a named run of posts read in order). It has no public page until one of its posts is live. Add posts with set-post-series, or with series_id on create-blog-draft.')]
class CreateSeries extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $slug = Str::slug($validated['slug'] ?? '') ?: Str::slug($validated['title']);

        if ($slug === '') {
            return Response::error('Give a title or slug with some letters or numbers in it.');
        }

        if (Series::where('slug', $slug)->exists()) {
            return Response::error("A series already uses the slug \"{$slug}\". Give another slug, or use list-series to find that one.");
        }

        $series = Series::create([
            'title' => $validated['title'],
            'slug' => $slug,
            'description' => filled($validated['description'] ?? null) ? $validated['description'] : null,
        ]);

        return Response::json(SeriesPresenter::full($series));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The series title (3 to 255 characters).')->required(),
            'slug' => $schema->string()->description('The URL slug, as in /blog/series/<slug>. Default: made from the title.'),
            'description' => $schema->string()->description('A short description shown on the series page and in the series box (up to 1000 characters).'),
        ];
    }
}
