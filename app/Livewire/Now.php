<?php

namespace App\Livewire;

use App\Models\BlogPost;
use App\Models\Project;
use App\Support\NowContent;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.main')]
#[Title('Now / Brag')]
class Now extends Component
{
    public function render(): View
    {
        $currentProjects = Project::inProgress();
        $recentlyCompletedProjects = Project::completed();

        return view('livewire.now', [
            'currentProjects' => (clone $currentProjects)
                ->take(3)
                ->get(['id', 'title', 'description', 'technologies', 'url']),
            'currentProjectsCount' => (clone $currentProjects)->count(),
            'recentlyCompletedProjects' => (clone $recentlyCompletedProjects)
                ->take(4)
                ->get(['id', 'title', 'description', 'technologies', 'url']),
            'recentlyCompletedProjectsCount' => (clone $recentlyCompletedProjects)->count(),
            'publishedPostsCount' => BlogPost::published()->count(),
            'totalBlogViews' => BlogPost::published()->sum('views'),
            ...NowContent::sections(),
            'lastUpdatedAt' => NowContent::lastUpdatedAt(),
        ])->layoutData([
            'description' => "What I'm building now and where I'm deliberately investing in growth: Laravel builds, AI-powered workflows, clear writing and continuous learning.",
        ]);
    }
}
