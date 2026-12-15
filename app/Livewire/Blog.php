<?php

namespace App\Livewire;

use App\Models\BlogPost;
use App\Models\Series;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.main')]
#[Title('Blog')]
class Blog extends Component
{
    use WithPagination;

    public $search = '';

    public $tag = '';

    public $sortBy = 'latest';

    /** A series slug: only that series' parts, in reading order. */
    public $series = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'tag' => ['except' => ''],
        'series' => ['except' => ''],
        'sortBy' => ['except' => 'latest'],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingTag()
    {
        $this->resetPage();
    }

    public function updatingSeries()
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = BlogPost::published();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('title', 'like', '%'.$this->search.'%')
                    ->orWhere('excerpt', 'like', '%'.$this->search.'%')
                    ->orWhere('content', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->tag) {
            $query->whereJsonContains('tags', $this->tag);
        }

        $activeSeries = $this->series
            ? Series::query()->withPublishedPosts()->where('slug', $this->series)->first()
            : null;

        if ($this->series) {
            // An unknown slug, or a series with no live parts, matches nothing.
            $query->where('series_id', $activeSeries?->id ?? 0);
        }

        match (true) {
            // Within a series, "latest" means reading order: part 1 first.
            $activeSeries && $this->sortBy === 'latest' => $query->orderInSeries(),
            $this->sortBy === 'oldest' => $query->orderBy('published_at', 'asc'),
            $this->sortBy === 'popular' => $query->orderBy('views', 'desc'),
            default => $query->orderBy('published_at', 'desc'),
        };

        if (auth()->check()) {
            $query->with(['reads' => function ($q) {
                $q->where('user_id', auth()->id());
            }]);
        }

        $posts = $query->with('image')->paginate(9);

        $tags = BlogPost::published()
            ->whereNotNull('tags')
            ->get()
            ->flatMap(fn ($post) => $post->tags ?? [])
            ->unique()
            ->sort()
            ->values();

        return view('livewire.blog', [
            'posts' => $posts,
            'tags' => $tags,
            'seriesOptions' => Series::query()->withPublishedPosts()->orderBy('title')->get(['id', 'title', 'slug']),
            'activeSeries' => $activeSeries,
        ]);
    }
}
