<?php

namespace App\Mcp\Tools\Blog;

use App\Models\Series;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List every blog series by title, each with its parts in reading order (id, title, status, part number, and whether it is live), its admin link, and its public page once a part is live.')]
class ListSeries extends AdminTool
{
    public function handle(Request $request): Response
    {
        $series = Series::query()->with('posts')->orderBy('title')->get();

        return Response::json([
            'series' => $series->map(SeriesPresenter::full(...))->all(),
        ]);
    }
}
