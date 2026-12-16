<?php

namespace App\Livewire;

use App\Models\BlogPost as BlogPostModel;
use App\Models\UserBlogRead;
use App\Support\PostContent;
use App\Support\StructuredData;
use App\Support\ViewCounter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.main')]
class BlogPost extends Component
{
    public BlogPostModel $post;

    public bool $isRead = false;

    public ?string $readAt = null;

    public function mount(BlogPostModel $post): void
    {
        // Drafts and scheduled posts aren't public: the admin is sent to the preview, everyone else gets a 404.
        if (! $post->isLive()) {
            abort_unless(auth()->user()?->isAdmin(), 404);

            throw new HttpResponseException(redirect()->route('admin.blog.preview', $post->id));
        }

        $this->post = $post->load('image');

        // Count the view unless it's a bot, the admin, or a repeat visit within the window
        app(ViewCounter::class)->record($this->post, request());

        if (auth()->check()) {
            $read = UserBlogRead::where('user_id', auth()->id())
                ->where('blog_post_id', $this->post->id)
                ->first();

            if ($read) {
                $this->isRead = true;
                $this->readAt = $read->created_at->format('d/m/Y');
            }
        }
    }

    public function markAsRead(): void
    {
        if (! auth()->check()) {
            return;
        }

        $read = UserBlogRead::firstOrCreate([
            'user_id' => auth()->id(),
            'blog_post_id' => $this->post->id,
        ]);

        $this->isRead = true;
        $this->readAt = $read->created_at->format('d/m/Y');
    }

    public function markAsUnread(): void
    {
        if (! auth()->check()) {
            return;
        }

        UserBlogRead::where('user_id', auth()->id())
            ->where('blog_post_id', $this->post->id)
            ->delete();

        $this->isRead = false;
        $this->readAt = null;
    }

    /**
     * Up to three other published posts, ranked by how many tags they share with this one,
     * then by most recent. Posts sharing no tags only fill the remaining places.
     *
     * @return Collection<int, BlogPostModel>
     */
    public function relatedPosts(): Collection
    {
        $tags = array_map('mb_strtolower', $this->post->tags ?? []);

        $ids = BlogPostModel::published()
            ->whereKeyNot($this->post->id)
            ->get(['id', 'tags', 'published_at'])
            ->sortBy([
                fn (BlogPostModel $a, BlogPostModel $b) => $this->sharedTagCount($b, $tags) <=> $this->sharedTagCount($a, $tags),
                fn (BlogPostModel $a, BlogPostModel $b) => $b->published_at <=> $a->published_at,
                fn (BlogPostModel $a, BlogPostModel $b) => $b->id <=> $a->id,
            ])
            ->take(3)
            ->pluck('id');

        return BlogPostModel::with('image')
            ->whereKey($ids)
            ->get()
            ->sortBy(fn (BlogPostModel $post) => $ids->search($post->id))
            ->values();
    }

    /** @param  list<string>  $tags  lower-cased tags of the current post */
    private function sharedTagCount(BlogPostModel $candidate, array $tags): int
    {
        return count(array_intersect($tags, array_map('mb_strtolower', $candidate->tags ?? [])));
    }

    public function render(): View
    {
        $content = PostContent::make($this->post->content);

        $socialCardUrl = $this->post->socialCardUrl();

        return view('livewire.blog-post', [
            'relatedPosts' => $this->relatedPosts(),
            'seriesNav' => $this->post->seriesNavigation(),
            'content' => $content,
        ])->title($this->post->title)->layoutData([
            'description' => $this->post->excerpt ?: Str::limit(strip_tags((string) $this->post->content), 180),
            'socialType' => 'article',
            'socialImage' => $socialCardUrl,
            'socialImageAlt' => $socialCardUrl ? $this->post->title : null,
            'publishedAt' => $this->post->published_at?->toIso8601String(),
            'jsonLd' => StructuredData::blogPost($this->post),
        ]);
    }
}
