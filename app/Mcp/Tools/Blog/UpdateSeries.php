<?php

namespace App\Mcp\Tools\Blog;

use App\Models\Series;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Change a series\' title, slug or description. Only the fields given change. Changing the slug of a series with live posts changes its public link, so that needs confirm: true.')]
class UpdateSeries extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'min:3', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'confirm' => ['sometimes', 'boolean'],
        ]);

        $series = Series::find($validated['id']);

        if (! $series) {
            return Response::error('No series found with that id.');
        }

        if (array_key_exists('title', $validated)) {
            $series->title = $validated['title'];
        }

        if (array_key_exists('description', $validated)) {
            $series->description = filled($validated['description']) ? $validated['description'] : null;
        }

        if (array_key_exists('slug', $validated)) {
            $slug = Str::slug($validated['slug']);

            if ($slug === '') {
                return Response::error('Give a slug with some letters or numbers in it.');
            }

            if (Series::where('slug', $slug)->whereKeyNot($series->id)->exists()) {
                return Response::error("Another series already uses the slug \"{$slug}\".");
            }

            if ($slug !== $series->slug && $series->publishedPosts()->exists() && ! ($validated['confirm'] ?? false)) {
                return Response::error('This series has live posts, so a new slug changes its public link and breaks old ones. Pass confirm: true only if the person asked for the new slug.');
            }

            $series->slug = $slug;
        }

        $series->save();

        return Response::json(SeriesPresenter::full($series));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The series id.')->required(),
            'title' => $schema->string()->description('New title (3 to 255 characters). The slug stays as it is.'),
            'slug' => $schema->string()->description('New URL slug.'),
            'description' => $schema->string()->description('New description (up to 1000 characters). Empty removes it.'),
            'confirm' => $schema->boolean()->description('Needed as true only to change the slug of a series that has live posts.'),
        ];
    }
}
