<?php

namespace App\Models;

use App\Support\PostContent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogPost extends Model
{
    use HasFactory;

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
    ];

    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
        'content_updated_at' => 'datetime',
        'views' => 'integer',
    ];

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

    /** Marked published, but with a go-live date still in the future. */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '>', now());
    }

    /** Whether the post is marked published but won't go live until a future date. */
    public function isScheduled(): bool
    {
        return $this->status === 'published' && $this->published_at?->isFuture() === true;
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
