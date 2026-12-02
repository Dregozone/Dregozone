<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A post emailed to subscribers. Status: queued → sending → sent (or failed).
 */
class NewsletterSend extends Model
{
    protected $fillable = ['blog_post_id', 'subject', 'status', 'recipients_count', 'sent_at'];

    protected $casts = [
        'recipients_count' => 'integer',
        'sent_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }
}
