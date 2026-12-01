<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'subject',
        'message',
        'type',
        'status',
        'metadata',
        'status_changed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'status_changed_at' => 'datetime',
    ];

    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    public function scopeUnread($query)
    {
        return $query->whereIn('status', ['new', 'read']);
    }

    /**
     * Work requests that are still new or only read after the configured number of hours.
     */
    public function scopeUnansweredWorkRequests($query)
    {
        return $query->where('type', 'work_request')
            ->whereIn('status', ['new', 'read'])
            ->where('created_at', '<=', now()->subHours((int) config('contact.unanswered_after_hours', 48)));
    }

    public function markAsRead(): void
    {
        $this->update(['status' => 'read']);
    }

    public function markAsReplied(): void
    {
        $this->update([
            'status' => 'replied',
            'status_changed_at' => now(),
        ]);
    }

    public function markAsIgnored(): void
    {
        $this->update([
            'status' => 'ignored',
            'status_changed_at' => now(),
        ]);
    }

    public function markAsActioned(): void
    {
        $this->update([
            'status' => 'actioned',
            'status_changed_at' => now(),
        ]);
    }
}
