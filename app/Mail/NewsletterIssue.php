<?php

namespace App\Mail;

use App\Models\BlogPost;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * A published post as a newsletter email to one subscriber.
 */
class NewsletterIssue extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public BlogPost $post,
        public NewsletterSubscriber $subscriber,
        public bool $isTest = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->isTest ? '[Test] ' : '').$this->post->title);
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-issue',
            with: [
                // A test of a post that isn't live yet links to the admin preview: its public page is a 404 until then.
                'postUrl' => $this->post->isLive() ? route('blog.post', $this->post) : route('admin.blog.preview', $this->post->id),
                'imageUrl' => $this->post->isLive() ? $this->post->socialCardUrl() : null,
                'isLive' => $this->post->isLive(),
                'summary' => $this->post->excerpt ?: Str::limit(strip_tags((string) $this->post->content), 400),
                'unsubscribeUrl' => $this->subscriber->unsubscribeUrl(),
            ],
        );
    }
}
