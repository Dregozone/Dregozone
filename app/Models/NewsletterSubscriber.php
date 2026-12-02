<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class NewsletterSubscriber extends Model
{
    use HasFactory;

    protected $fillable = [
        'email',
        'name',
        'is_subscribed',
        'subscribed_at',
        'confirmed_at',
        'consent_ip_hash',
        'unsubscribed_at',
        'secret_key',
        'emails_sent',
    ];

    protected $casts = [
        'is_subscribed' => 'boolean',
        'subscribed_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
        'emails_sent' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $subscriber) {
            if (empty($subscriber->secret_key)) {
                $subscriber->secret_key = Str::random(64);
            }
        });
    }

    public function scopeSubscribed($query)
    {
        return $query->where('is_subscribed', true);
    }

    /**
     * Subscribed and confirmed: the only people newsletters go to, and the only ones counted.
     */
    public function scopeActive($query)
    {
        return $query->where('is_subscribed', true)->whereNotNull('confirmed_at');
    }

    /**
     * Subscribed, but hasn't clicked the confirmation link yet.
     */
    public function scopePending($query)
    {
        return $query->where('is_subscribed', true)->whereNull('confirmed_at');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->is_subscribed && $this->isConfirmed();
    }

    /**
     * Confirm the subscription. Returns true only the first time, so the welcome email goes once.
     */
    public function confirm(): bool
    {
        if ($this->isConfirmed()) {
            return false;
        }

        $this->forceFill(['confirmed_at' => now()])->save();

        return true;
    }

    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->addDays((int) config('newsletter.confirmation_days', 7)),
            ['subscriber' => $this->id],
        );
    }

    public function unsubscribeUrl(): string
    {
        return route('emails.unsubscribe', ['email' => $this->email, 'key' => $this->secret_key]);
    }

    public function unsubscribe(): void
    {
        $this->update([
            'is_subscribed' => false,
            'unsubscribed_at' => now(),
        ]);
    }
}
