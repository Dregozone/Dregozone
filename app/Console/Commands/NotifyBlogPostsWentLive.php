<?php

namespace App\Console\Commands;

use App\Mail\BlogPostWentLive;
use App\Models\BlogPost;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Emails the admin when a post goes live. A post published now is emailed about straight after
 * it's saved (BlogPost::booted); a scheduled post is picked up by the hourly run in
 * routes/console.php, so its email can arrive up to an hour after it goes live.
 */
class NotifyBlogPostsWentLive extends Command
{
    protected $signature = 'blog:notify-went-live';

    protected $description = 'Email the admin about blog posts that have gone live since the last run';

    public function handle(): int
    {
        $recipient = config('services.admin_notify.email');

        if (blank($recipient)) {
            $this->warn('ADMIN_NOTIFY_EMAIL is not set, so no go-live emails were sent.');

            return self::SUCCESS;
        }

        $sent = 0;

        foreach (BlogPost::query()->awaitingLiveNotification()->orderBy('published_at')->get() as $post) {
            // Claim the post first, so two overlapping runs can never both email about it.
            $claimed = BlogPost::query()->whereKey($post->id)->whereNull('live_notified_at')
                ->update(['live_notified_at' => now()]);

            if ($claimed !== 1) {
                continue;
            }

            try {
                Mail::to($recipient)->send(new BlogPostWentLive($post));
                $sent++;
            } catch (Throwable $exception) {
                // Let the next run try again.
                BlogPost::query()->whereKey($post->id)->update(['live_notified_at' => null]);
                report($exception);
            }
        }

        $this->info($sent === 0 ? 'No posts have gone live.' : "Emailed about {$sent} post(s) that went live.");

        return self::SUCCESS;
    }
}
