<?php

namespace App\Livewire\Admin;

use App\Models\Series;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Series')]
class SeriesList extends Component
{
    /** Deleting a series keeps its posts: they just stop being in a series. */
    public function deleteSeries(int $seriesId): void
    {
        $series = Series::findOrFail($seriesId);
        $series->posts()->update(['series_id' => null, 'series_order' => null]);
        $series->delete();

        session()->flash('message', 'Series deleted. Its posts are kept.');
    }

    public function render(): View
    {
        return view('livewire.admin.series-list', [
            'seriesList' => Series::query()
                ->withCount(['posts', 'posts as published_posts_count' => fn ($query) => $query->published()])
                ->orderBy('title')
                ->get(),
        ]);
    }
}
