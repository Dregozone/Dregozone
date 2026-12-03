<?php

namespace App\Livewire;

use App\Livewire\Concerns\VerifiesTurnstile;
use App\Mail\AdminNotifier;
use App\Mail\ContactAcknowledgement;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.main')]
#[Title('Contact')]
class Contact extends Component
{
    use VerifiesTurnstile;

    public $name = '';

    public $email = '';

    public $subject = '';

    public $message = '';

    public $type = 'general';

    public $budget = '';

    public $timeline = '';

    public $projectType = '';

    protected $rules = [
        'name' => 'required|min:2|max:255',
        'email' => 'required|email|max:255',
        'subject' => 'required|min:5|max:255',
        'message' => 'required|min:10',
        'type' => 'required|in:work_request,general,partnership',
    ];

    public function submit(AdminNotifier $adminNotifier)
    {
        $this->validate();
        $this->verifyTurnstile();

        $metadata = [];

        if ($this->type === 'work_request') {
            $metadata = [
                'budget' => $this->budget,
                'timeline' => $this->timeline,
                'projectType' => $this->projectType,
            ];
        }

        $contactMessage = ContactMessage::create([
            'name' => $this->name,
            'email' => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
            'type' => $this->type,
            'metadata' => $metadata,
        ]);

        $adminNotifier->notifyOfContactMessage($contactMessage);
        $this->acknowledge($contactMessage);

        $this->reset(['name', 'email', 'subject', 'message', 'budget', 'timeline', 'projectType']);
        $this->type = 'general';

        session()->flash('message', 'Thank you for your message! I\'ll get back to you soon.');
    }

    /**
     * Queue a confirmation to the sender, at most once per address per throttle window, so the
     * form can't be used to flood someone else's inbox. A mail failure never fails the form.
     */
    protected function acknowledge(ContactMessage $contactMessage): void
    {
        $key = 'contact-acknowledgement:'.hash('sha256', mb_strtolower(trim($contactMessage->email)));
        $decaySeconds = (int) config('contact.acknowledgement_throttle_minutes', 60) * 60;

        RateLimiter::attempt($key, 1, function () use ($contactMessage): void {
            try {
                Mail::to($contactMessage->email, $contactMessage->name)
                    ->queue(new ContactAcknowledgement($contactMessage));
            } catch (Throwable $exception) {
                report($exception);
            }
        }, $decaySeconds);
    }

    public function render()
    {
        return view('livewire.contact');
    }
}
