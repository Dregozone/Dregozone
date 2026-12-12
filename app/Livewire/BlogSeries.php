<?php

namespace App\Livewire;

use App\Models\Series;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.main')]
class BlogSeries extends Component
{
    public Series $series;

    public function mount(Series $series): void
    {
        // A series with no live parts doesn't exist as far as the public is concerned.
        abort_unless($series->publishedPosts()->exists(), 404);

        $this->series = $series;
    }

    public function render(): View
    {
        $posts = $this->series->publishedPosts()->with('image')->get();

        return view('livewire.blog-series', [
            'posts' => $posts,
        ])->title($this->series->title)->layoutData([
            'description' => $this->series->description
                ? Str::limit($this->series->description, 180)
                : "A {$posts->count()}-part series by Anders Learmonth.",
        ]);
    }
}
