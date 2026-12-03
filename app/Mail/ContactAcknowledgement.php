<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells someone who used the contact form that their message arrived and when to expect a reply.
 */
class ContactAcknowledgement extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage) {}

    public function envelope(): Envelope
    {
        $replyTo = config('services.admin_notify.email');

        return new Envelope(
            replyTo: filled($replyTo) ? [$replyTo] : [],
            subject: "Thanks, I've got your message",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-acknowledgement',
            with: [
                'canReply' => filled(config('services.admin_notify.email')),
                'replyTime' => config('contact.reply_time'),
                'isWorkRequest' => $this->contactMessage->type === 'work_request',
            ],
        );
    }
}
