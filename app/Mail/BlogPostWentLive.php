<?php

namespace App\Mail;

use App\Models\BlogPost;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the admin a blog post has just gone live, with links to it and to its admin pages.
 */
class BlogPostWentLive extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BlogPost $post) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Blog post published: '.$this->post->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.blog-post-went-live',
            with: [
                'wentLiveAt' => $this->post->published_at->timezone('Europe/London')->format('D j M Y, H:i T'),
                'postUrl' => route('blog.post', $this->post),
                'editUrl' => route('admin.blog.edit', $this->post->id),
                'previewUrl' => route('admin.blog.preview', $this->post->id),
                'series' => $this->post->series,
            ],
        );
    }
}
