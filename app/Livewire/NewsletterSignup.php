<?php

namespace App\Livewire;

use App\Livewire\Concerns\VerifiesTurnstile;
use App\Newsletter\SubscriptionService;
use Livewire\Component;

class NewsletterSignup extends Component
{
    use VerifiesTurnstile;

    public $email = '';

    public $name = '';

    public $subscribed = false;

    protected $rules = [
        'email' => 'required|email|max:255',
        'name' => 'nullable|min:2|max:255',
    ];

    /**
     * Start a double opt-in. The reply is the same whether or not the address is already on the list.
     */
    public function subscribe(SubscriptionService $subscriptions)
    {
        $this->validate();
        $this->verifyTurnstile();

        $subscriptions->subscribe($this->email, $this->name, request()->ip());

        $this->subscribed = true;
        $this->reset(['email', 'name']);
    }

    public function render()
    {
        return view('livewire.newsletter-signup');
    }
}
