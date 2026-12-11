<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use App\Newsletter\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NewsletterController extends Controller
{
    /**
     * Confirm a subscription from the signed link in the confirmation email.
     */
    public function confirm(Request $request, int $subscriber, SubscriptionService $subscriptions): Response
    {
        $record = NewsletterSubscriber::find($subscriber);

        if (! $request->hasValidSignature() || ! $record) {
            return response()->view('newsletter.confirmed', [
                'success' => false,
                'heading' => 'This link has expired',
                'message' => 'Confirmation links work for '.config('newsletter.confirmation_days', 7)." days, and this one isn't valid any more. Sign up again and I'll send a new one.",
            ], 403);
        }

        if (! $subscriptions->confirm($record)) {
            return response()->view('newsletter.confirmed', [
                'success' => false,
                'heading' => 'You unsubscribed',
                'message' => "You've unsubscribed since this link was sent, so I haven't added you back. Sign up again if you'd like new posts by email.",
            ], 410);
        }

        return response()->view('newsletter.confirmed', [
            'success' => true,
            'heading' => "You're subscribed",
            'message' => 'Thanks for confirming. New posts will arrive in your inbox. '.config('newsletter.frequency'),
        ]);
    }
}
