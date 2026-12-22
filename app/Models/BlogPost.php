<?php

namespace App\Models;

use App\Support\PostContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;

class BlogPost extends Model
{
    use HasFactory;

    /** Publish times are entered and shown in the site owner's timezone, and stored in UTC. */
    public const TIMEZONE = 'Europe/London';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'tags',
        'status',
        'published_at',
        'content_updated_at',
        'views',
        'series_id',
        'series_order',
    ];

    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
        'content_updated_at' => 'datetime',
        'live_notified_at' => 'datetime',
        'views' => 'integer',
        'series_order' => 'integer',
    ];

    protected static function booted(): void
    {
        // A post taken back to a draft, or moved to a future date, will go live again:
        // clear the mark so the admin hears about that go-live too (blog:notify-went-live).
        static::saving(function (BlogPost $post): void {
            if (! $post->isLive()) {
                $post->live_notified_at = null;
            }
        });

        // A post that is live now and not yet emailed about (published now, or a scheduled one
        // edited after its time) is emailed about straight after the response, rather than
        // waiting for the hourly check, which only has to catch scheduled posts going live.
        static::saved(function (BlogPost $post): void {
            if ($post->isLive() && $post->live_notified_at === null) {
                dispatch(fn () => Artisan::call('blog:notify-went-live'))->afterResponse();
            }
        });
    }

    /** Whole minutes to read the post, at about 230 words a minute. */
    public function readingMinutes(): int
    {
        return PostContent::readingMinutes($this->content);
    }

    /**
     * The date to show as "Updated", or null: only when the words were edited more than
     * a day after the post was published.
     */
    public function updatedDate(): ?CarbonInterface
    {
        if (! $this->published_at || ! $this->content_updated_at) {
            return null;
        }

        return $this->content_updated_at->greaterThan($this->published_at->copy()->addDay())
            ? $this->content_updated_at
            : null;
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    /** Published with a publish date that has come: what the public may see (the same test as scopePublished). */
    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->lte(now());
    }

    /** Set to go live by itself at a future publish date (stored as published, hidden until then). */
    public function isScheduled(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->gt(now());
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '>', now());
    }

    /**
     * The status to show in the admin: draft, scheduled or published. Worked out from the clock,
     * so a scheduled post becomes published the moment its time comes.
     */
    public function displayStatus(): string
    {
        return $this->isScheduled() ? 'scheduled' : $this->status;
    }

    /** The publish date and time in UK time, such as "Thu 24 Dec 2026, 09:00 GMT". */
    public function publishTimeLabel(): ?string
    {
        return $this->published_at?->copy()->timezone(self::TIMEZONE)->format('D j M Y, H:i T');
    }

    /** Live, but the admin hasn't been emailed that it went live yet. */
    public function scopeAwaitingLiveNotification($query)
    {
        return $query->published()->whereNull('live_notified_at');
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    /**
     * Where this post sits in its series, counting live parts only: the series, its live parts in
     * order, this post's 1-based position, and the live parts either side. Null when the post isn't
     * in a series, or isn't live itself (so an unpublished part never shows series navigation).
     *
     * @return array{series: Series, parts: Collection<int, BlogPost>, position: int, total: int, previous: ?BlogPost, next: ?BlogPost}|null
     */
    public function seriesNavigation(): ?array
    {
        if (! $this->series_id || ! $this->series) {
            return null;
        }

        $parts = $this->series->publishedPosts()->get(['id', 'title', 'slug', 'series_id', 'series_order', 'published_at']);
        $index = $parts->search(fn (BlogPost $part) => $part->is($this));

        if ($index === false) {
            return null;
        }

        return [
            'series' => $this->series,
            'parts' => $parts,
            'position' => $index + 1,
            'total' => $parts->count(),
            'previous' => $parts->get($index - 1),
            'next' => $parts->get($index + 1),
        ];
    }

    /** Reading order within a series: position, then publish date, then id. */
    public function scopeOrderInSeries($query)
    {
        return $query->orderByRaw('series_order is null')
            ->orderBy('series_order')
            ->orderBy('published_at')
            ->orderBy('id');
    }

    public function scopeFeatured($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc');
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(UploadedImage::class, 'image_id');
    }

    public function uploadedImage(): BelongsTo
    {
        return $this->belongsTo(UploadedImage::class, 'image_id');
    }

    /**
     * The link preview image for this post: its header image cropped to 1200×630, or null
     * when the post has no image suitable for a card and the site default should be used.
     */
    public function socialCardUrl(): ?string
    {
        if (! $this->image?->isSuitableForSocialCard()) {
            return null;
        }

        return route('blog.post.card', ['post' => $this, 'v' => $this->image->updated_at?->timestamp]);
    }

    public function viewRecords(): HasMany
    {
        return $this->hasMany(UserBlogView::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(UserBlogRead::class);
    }
}
