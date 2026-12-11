<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Reminds the admin of work requests that haven't been replied to, actioned or ignored.
 */
class UnansweredWorkRequests extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, ContactMessage>  $contactMessages
     */
    public function __construct(public Collection $contactMessages, public int $hours) {}

    public function envelope(): Envelope
    {
        $count = $this->contactMessages->count();

        return new Envelope(
            subject: 'Dregozone — '.$count.' unanswered work '.($count === 1 ? 'request' : 'requests'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.unanswered-work-requests',
            with: [
                'adminUrl' => route('admin.contact-messages.index'),
            ],
        );
    }
}
