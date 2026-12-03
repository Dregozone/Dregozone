<?php

namespace App\Console\Commands;

use App\Mail\UnansweredWorkRequests;
use App\Models\ContactMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class RemindUnansweredWorkRequests extends Command
{
    protected $signature = 'contact:remind-unanswered';

    protected $description = 'Email the admin about work requests still new or unread after 48 hours';

    public function handle(): int
    {
        $hours = (int) config('contact.unanswered_after_hours', 48);

        $messages = ContactMessage::query()
            ->unansweredWorkRequests()
            ->oldest()
            ->get();

        if ($messages->isEmpty()) {
            $this->info('No unanswered work requests.');

            return self::SUCCESS;
        }

        $recipient = config('services.admin_notify.email');

        if (blank($recipient)) {
            $this->warn($messages->count().' unanswered work request(s), but ADMIN_NOTIFY_EMAIL is not set, so no email was sent.');

            return self::SUCCESS;
        }

        Mail::to($recipient)->send(new UnansweredWorkRequests($messages, $hours));

        $this->info('Reminded the admin of '.$messages->count().' unanswered work request(s).');

        return self::SUCCESS;
    }
}
