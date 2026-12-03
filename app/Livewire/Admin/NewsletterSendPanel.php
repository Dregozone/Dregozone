<?php

namespace App\Livewire\Admin;

use App\Jobs\SendNewsletter;
use App\Mail\NewsletterIssue;
use App\Models\BlogPost;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Livewire\Component;
use Throwable;

/**
 * "Send test to me" and "Send to N subscribers" for one post, on the admin preview page.
 */
class NewsletterSendPanel extends Component
{
    public BlogPost $post;

    public ?string $notice = null;

    public ?string $error = null;

    public function sendTest(): void
    {
        $this->authorizeAdmin();
        $this->reset(['notice', 'error']);

        $admin = auth()->user();

        // A stand-in subscriber, never saved, so the test goes to the admin alone.
        $testSubscriber = new NewsletterSubscriber([
            'email' => $admin->email,
            'name' => $admin->name,
        ]);
        $testSubscriber->secret_key = 'test-send';

        try {
            Mail::to($admin->email, $admin->name)->sendNow(new NewsletterIssue($this->post, $testSubscriber, isTest: true));
            $this->notice = 'Test sent to your own address.';
        } catch (Throwable $exception) {
            report($exception);
            $this->error = "The test email couldn't be sent: check the mail settings.";
        }
    }

    public function sendToSubscribers(): void
    {
        $this->authorizeAdmin();
        $this->reset(['notice', 'error']);

        if (! $this->isSendable()) {
            $this->error = 'Only published posts that haven\'t been sent can go to subscribers.';

            return;
        }

        try {
            $send = NewsletterSend::create([
                'blog_post_id' => $this->post->id,
                'subject' => $this->post->title,
                'status' => 'queued',
            ]);
        } catch (QueryException) {
            // Another tab or a double click got there first: the unique key stops a second send.
            $this->error = 'This post has already been sent.';

            return;
        }

        SendNewsletter::dispatch($send);

        $this->notice = 'Sending to subscribers. The history on the newsletter page shows when it\'s done.';
    }

    private function isSendable(): bool
    {
        return BlogPost::published()->whereKey($this->post->id)->exists()
            && ! NewsletterSend::where('blog_post_id', $this->post->id)->exists();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public function render(): View
    {
        return view('livewire.admin.newsletter-send-panel', [
            'isPublished' => BlogPost::published()->whereKey($this->post->id)->exists(),
            'existingSend' => NewsletterSend::where('blog_post_id', $this->post->id)->first(),
            'subscriberCount' => NewsletterSubscriber::active()->count(),
        ]);
    }
}
