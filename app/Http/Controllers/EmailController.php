<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EmailController extends Controller
{
    public function unsubscribe(Request $request)
    {
        $email = $request->query('email');
        $key = $request->query('key');

        if (! $email || ! $key) {
            return view('emails.unsubscribe', [
                'success' => false,
                'message' => 'Invalid unsubscribe link. Please check the link in your email.',
            ]);
        }

        $subscriber = NewsletterSubscriber::where('email', $email)->first();

        if (! $subscriber || ! hash_equals($subscriber->secret_key, $key)) {
            return view('emails.unsubscribe', [
                'success' => false,
                'message' => 'Invalid unsubscribe link. The email address or key provided is incorrect.',
            ]);
        }

        if (! $subscriber->is_subscribed) {
            return view('emails.unsubscribe', [
                'success' => true,
                'message' => 'You are already unsubscribed from the newsletter.',
            ]);
        }

        $subscriber->unsubscribe();

        return view('emails.unsubscribe', [
            'success' => true,
            'message' => 'You have been successfully unsubscribed from the newsletter.',
        ]);
    }

    /**
     * One-click unsubscribe from a mail client (List-Unsubscribe-Post). Answers without a page.
     */
    public function oneClickUnsubscribe(Request $request): Response
    {
        $subscriber = NewsletterSubscriber::where('email', (string) $request->query('email'))->first();
        $key = (string) $request->query('key');

        if (! $subscriber || $key === '' || ! hash_equals($subscriber->secret_key, $key)) {
            return response('Invalid unsubscribe link.', 404);
        }

        if ($subscriber->is_subscribed) {
            $subscriber->unsubscribe();
        }

        return response('Unsubscribed.', 200);
    }

    public function exportActiveSubscribers(): JsonResponse
    {
        $emails = NewsletterSubscriber::active()
            ->orderBy('subscribed_at', 'desc')
            ->pluck('email');

        return response()->json(['active_subscribers' => $emails])
            ->header('Content-Disposition', 'inline; filename="active-subscribers.json"');
    }
}
