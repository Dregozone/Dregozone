<?php

namespace App\Livewire\Admin;

use App\Models\BlogPost;
use App\Models\Series;
use App\Models\Tag;
use App\Support\DraftAssistant\DraftAssistant;
use App\Support\DraftAssistant\DraftAssistantException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class BlogPostForm extends Component
{
    public BlogPost $post;

    public $title = '';

    public $excerpt = '';

    public $content = '';

    public $tags = [];

    public $status = 'draft';

    public ?int $pendingImageId = null;

    public $published_at;

    public $series_id = null;

    public $series_order = null;

    public $isEditing = false;

    public array $availableTags = [];

    public string $newTagName = '';

    public bool $showNewTagInput = false;

    /** @var array{excerpt: string, tags: list<string>, social_description: string}|null */
    public ?array $suggestions = null;

    public ?string $suggestionError = null;

    public const SUGGEST_PER_MINUTE = 6;

    protected $rules = [
        'title' => 'required|min:3|max:255',
        'excerpt' => 'required|min:10|max:500',
        'content' => 'required|min:50',
        'tags' => 'array',
        'status' => 'required|in:draft,scheduled,published',
        'published_at' => 'nullable|required_if:status,scheduled|date',
        'newTagName' => 'nullable|string|max:100',
        'series_id' => 'nullable|integer|exists:series,id',
        'series_order' => 'nullable|required_with:series_id|integer|min:1|max:999',
    ];

    protected $messages = [
        'published_at.required_if' => 'Choose the date and time the post should go live.',
        'series_order.required_with' => 'Give the part number in the series.',
    ];

    public function mount($postId = null): void
    {
        $this->availableTags = Tag::allNames()->toArray();

        if ($postId) {
            $this->post = BlogPost::findOrFail($postId);
            $this->isEditing = true;
            $this->title = $this->post->title;
            $this->excerpt = $this->post->excerpt;
            $this->content = $this->post->content;
            $this->tags = $this->post->tags ?? [];
            $this->status = $this->post->displayStatus();
            $this->published_at = $this->post->published_at?->copy()->timezone(BlogPost::TIMEZONE)->format('Y-m-d\TH:i');
            $this->pendingImageId = $this->post->image_id;
            $this->series_id = $this->post->series_id;
            $this->series_order = $this->post->series_order;
        } else {
            $this->post = new BlogPost;
        }
    }

    public function createTag(): void
    {
        $this->validateOnly('newTagName', [
            'newTagName' => 'required|string|min:2|max:100',
        ]);

        $name = trim($this->newTagName);

        $tag = Tag::createFromName($name);

        if (! in_array($tag->name, $this->availableTags)) {
            $this->availableTags[] = $tag->name;
            sort($this->availableTags);
        }

        if (! in_array($tag->name, $this->tags)) {
            $this->tags[] = $tag->name;
        }

        $this->newTagName = '';
        $this->showNewTagInput = false;
    }

    /**
     * Ask the draft assistant for an excerpt, tags and a social description. Nothing is filled in
     * or saved: suggestions appear beside the fields until the admin uses one and saves.
     */
    public function suggest(DraftAssistant $assistant): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $this->suggestions = null;
        $this->suggestionError = null;

        if (! DraftAssistant::isConfigured()) {
            return;
        }

        if (blank($this->title) || blank(strip_tags((string) $this->content))) {
            $this->suggestionError = 'Add a title and some content first.';

            return;
        }

        $key = 'draft-assistant:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, self::SUGGEST_PER_MINUTE)) {
            $this->suggestionError = 'Too many suggestions in a row. Try again in '.RateLimiter::availableIn($key).' seconds.';

            return;
        }

        RateLimiter::hit($key, 60);

        try {
            $this->suggestions = $assistant->suggest((string) $this->title, (string) $this->content)->toArray();
        } catch (DraftAssistantException $exception) {
            $this->suggestionError = $exception->getMessage();
        }
    }

    public function useSuggestedExcerpt(): void
    {
        if (filled($this->suggestions['excerpt'] ?? null)) {
            $this->excerpt = $this->suggestions['excerpt'];
        }
    }

    /**
     * Add the suggested tags to the post's tags. New tags only become Tag records when the post is saved.
     */
    public function useSuggestedTags(): void
    {
        foreach ($this->suggestions['tags'] ?? [] as $tag) {
            if (! in_array($tag, $this->availableTags, true)) {
                $this->availableTags[] = $tag;
            }

            if (! in_array($tag, $this->tags, true)) {
                $this->tags[] = $tag;
            }
        }

        sort($this->availableTags);
    }

    /** Switching a scheduled post to Published means now, so drop the future date. */
    public function updatedStatus(string $value): void
    {
        if ($value === 'published' && $this->publishDate()?->isFuture()) {
            $this->published_at = null;
        }
    }

    /** The publish date field, typed in UK time, as the UTC time to store. */
    private function publishDate(): ?Carbon
    {
        return filled($this->published_at)
            ? rescue(fn () => Carbon::parse($this->published_at, BlogPost::TIMEZONE)->utc(), null, false)
            : null;
    }

    /** Choosing a series suggests the next free part number. */
    public function updatedSeriesId($value): void
    {
        if (! $value) {
            $this->series_order = null;

            return;
        }

        if (blank($this->series_order)) {
            $this->series_order = (int) BlogPost::query()
                ->where('series_id', $value)
                ->whereKeyNot($this->post->id ?? 0)
                ->max('series_order') + 1;
        }
    }

    public function save(): void
    {
        $this->series_id = $this->series_id ?: null;
        $this->series_order = filled($this->series_order) ? $this->series_order : null;

        $this->validate();

        $publishAt = $this->publishDate();

        if ($this->status === 'scheduled' && ! $publishAt?->isFuture()) {
            $this->addError('published_at', 'Choose a time in the future, or set the status to Published to publish now.');

            return;
        }

        foreach ($this->tags as $tag) {
            if (! in_array($tag, Tag::allNames()->all(), true)) {
                Tag::createFromName($tag);
            }
        }

        $this->post->title = $this->title;
        $this->post->slug = Str::slug($this->title);
        $this->post->excerpt = $this->excerpt;
        $this->post->content = $this->content;
        $this->post->tags = $this->tags;
        // Scheduled is stored as published with a future date: the post goes live when it comes.
        $this->post->status = $this->status === 'draft' ? 'draft' : 'published';
        $this->post->published_at = $this->status === 'draft' ? null : ($publishAt ?? now());

        $this->post->image_id = $this->pendingImageId;
        $this->post->series_id = $this->series_id ?: null;
        $this->post->series_order = $this->post->series_id ? (int) $this->series_order : null;

        if ($this->post->exists && $this->post->isDirty(['title', 'content'])) {
            $this->post->content_updated_at = now();
        }

        $this->post->save();

        session()->flash('message', match (true) {
            $this->post->isScheduled() => 'Post scheduled: it goes live on '.$this->post->publishTimeLabel().'.',
            $this->isEditing => 'Post updated successfully!',
            default => 'Post created successfully!',
        });

        $this->redirect(route('admin.blog.index'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admin.blog-post-form', [
            'assistantEnabled' => DraftAssistant::isConfigured(),
            'seriesOptions' => Series::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }
}
