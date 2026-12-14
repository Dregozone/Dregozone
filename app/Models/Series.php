<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A named run of blog posts read in order (part 1, part 2…). Only live parts are ever shown publicly.
 */
class Series extends Model
{
    use HasFactory;

    protected $table = 'series';

    protected $fillable = ['title', 'slug', 'description'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Every part, published or not, in reading order. */
    public function posts(): HasMany
    {
        return $this->hasMany(BlogPost::class)->orderInSeries();
    }

    /** Only the parts that are live, in reading order. */
    public function publishedPosts(): HasMany
    {
        return $this->posts()->published();
    }

    /** Series with at least one live part. */
    public function scopeWithPublishedPosts(Builder $query): Builder
    {
        return $query->whereHas('posts', fn (Builder $posts) => $posts->published());
    }
}
