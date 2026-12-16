<?php

namespace App\Mcp\Tools\Blog;

use App\Models\Series;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Read one blog series by id or slug: its title, description, and every part in reading order, published or not.')]
class GetSeries extends AdminTool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => ['required_without:slug', 'nullable', 'integer'],
            'slug' => ['required_without:id', 'nullable', 'string'],
        ]);

        $series = isset($validated['id'])
            ? Series::find($validated['id'])
            : Series::firstWhere('slug', $validated['slug']);

        if (! $series) {
            return Response::error('No series found with that id or slug.');
        }

        return Response::json(SeriesPresenter::full($series));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The series id. Give this or slug.'),
            'slug' => $schema->string()->description('The series slug. Give this or id.'),
        ];
    }
}
