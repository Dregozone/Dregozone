<?php

namespace App\Jobs;

use App\Mail\NewsletterIssue;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Queues one newsletter email per confirmed subscriber, spread out to about
 * newsletter.send_per_minute, and records the send.
 */
class SendNewsletter implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public NewsletterSend $send) {}

    public function handle(): void
    {
        $send = $this->send->fresh(['post']);

        if (! $send || $send->status !== 'queued' || ! $send->post) {
            return;
        }

        $send->update(['status' => 'sending']);

        $perMinute = max(1, (int) config('newsletter.send_per_minute', 60));
        $count = 0;

        NewsletterSubscriber::query()->active()->chunkById(100, function ($subscribers) use ($send, $perMinute, &$count): void {
            foreach ($subscribers as $subscriber) {
                $delay = now()->addSeconds(intdiv($count, $perMinute) * 60);

                Mail::to($subscriber->email, $subscriber->name)
                    ->queue((new NewsletterIssue($send->post, $subscriber))->delay($delay));

                $subscriber->increment('emails_sent');
                $count++;
            }
        });

        $send->update([
            'status' => 'sent',
            'recipients_count' => $count,
            'sent_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $this->send->update(['status' => 'failed']);
    }
}
