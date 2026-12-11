<?php

namespace App\Newsletter;

use App\Mail\NewsletterConfirmation;
use App\Mail\NewsletterWelcome;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Double opt-in for the newsletter: sign-ups start unconfirmed and get a confirmation link.
 *
 * Every outcome looks the same to the person signing up, so the form never reveals whether an
 * address is already on the list.
 */
class SubscriptionService
{
    /**
     * Record a sign-up and send a confirmation link when one is needed.
     */
    public function subscribe(string $email, ?string $name = null, ?string $ip = null): NewsletterSubscriber
    {
        $email = trim($email);
        $subscriber = NewsletterSubscriber::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first();

        if ($subscriber?->isActive()) {
            return $subscriber;
        }

        $attributes = [
            'is_subscribed' => true,
            'subscribed_at' => now(),
            'unsubscribed_at' => null,
            'consent_ip_hash' => $ip ? $this->hashIp($ip) : null,
        ];

        if ($subscriber === null) {
            $subscriber = NewsletterSubscriber::create([
                'email' => $email,
                'name' => filled($name) ? $name : null,
            ] + $attributes);
        } else {
            // Coming back after unsubscribing needs a fresh confirmation, so nobody can re-add someone else.
            $subscriber->forceFill($attributes + ['confirmed_at' => null])->save();
        }

        $this->sendConfirmation($subscriber);

        return $subscriber;
    }

    /**
     * A signed-in user with a verified email: their address is already proven, so confirm straight away.
     */
    public function subscribeVerified(string $email, ?string $name = null): NewsletterSubscriber
    {
        $subscriber = NewsletterSubscriber::query()->whereRaw('lower(email) = ?', [mb_strtolower($email)])->first()
            ?? new NewsletterSubscriber(['email' => $email, 'name' => $name]);

        $wasActive = $subscriber->exists && $subscriber->isActive();

        $subscriber->forceFill([
            'is_subscribed' => true,
            'subscribed_at' => $subscriber->subscribed_at ?? now(),
            'unsubscribed_at' => null,
            'confirmed_at' => $subscriber->confirmed_at ?? now(),
        ])->save();

        if (! $wasActive) {
            $this->sendWelcome($subscriber);
        }

        return $subscriber;
    }

    /**
     * Confirm from a link, sending the welcome email the first time.
     */
    public function confirm(NewsletterSubscriber $subscriber): bool
    {
        if (! $subscriber->is_subscribed) {
            return false;
        }

        if ($subscriber->confirm()) {
            $this->sendWelcome($subscriber);
        }

        return true;
    }

    /**
     * Queue a confirmation link, at most once per address per throttle window.
     */
    public function sendConfirmation(NewsletterSubscriber $subscriber): void
    {
        $key = 'newsletter-confirmation:'.hash('sha256', mb_strtolower($subscriber->email));
        $decay = (int) config('newsletter.confirmation_throttle_minutes', 10) * 60;

        RateLimiter::attempt($key, 1, function () use ($subscriber): void {
            $this->queue(fn () => Mail::to($subscriber->email, $subscriber->name)->queue(new NewsletterConfirmation($subscriber)));
        }, $decay);
    }

    private function sendWelcome(NewsletterSubscriber $subscriber): void
    {
        $this->queue(fn () => Mail::to($subscriber->email, $subscriber->name)->queue(new NewsletterWelcome($subscriber)));
    }

    /** A mail failure is reported, but never fails the sign-up. */
    private function queue(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function hashIp(string $ip): string
    {
        return hash_hmac('sha256', $ip, (string) config('app.key'));
    }
}
