<?php

namespace App\Livewire\Settings;

use App\Models\NewsletterSubscriber;
use App\Newsletter\SubscriptionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.main')]
#[Title('Newsletter')]
class Newsletter extends Component
{
    public string $subscriptionStatus = 'unsubscribed';

    public bool $saved = false;

    public bool $pendingConfirmation = false;

    /**
     * Mount the component and load the user's current subscription status.
     */
    public function mount(): void
    {
        $this->loadStatus();
    }

    /**
     * Livewire lifecycle hook: called automatically when subscriptionStatus changes.
     * Delegates to updateSubscriptionStatus so wire:change and test ->set() both work.
     */
    public function updatedSubscriptionStatus(): void
    {
        $this->updateSubscriptionStatus();
    }

    /**
     * Update the newsletter subscription status whenever the radio selection changes. A verified
     * email is confirmed straight away; otherwise a confirmation link is sent first.
     */
    public function updateSubscriptionStatus(): void
    {
        $user = Auth::user();
        $subscriptions = app(SubscriptionService::class);

        if ($this->subscriptionStatus === 'subscribed') {
            if ($user->hasVerifiedEmail()) {
                $subscriptions->subscribeVerified($user->email, $user->name);
            } else {
                $subscriptions->subscribe($user->email, $user->name, request()->ip());
            }
        } else {
            $this->getCurrentSubscriber()?->unsubscribe();
        }

        $this->loadStatus();
        $this->saved = true;
    }

    private function loadStatus(): void
    {
        $subscriber = $this->getCurrentSubscriber();

        $this->pendingConfirmation = (bool) ($subscriber?->is_subscribed && ! $subscriber->isConfirmed());
        $this->subscriptionStatus = ($subscriber?->is_subscribed) ? 'subscribed' : 'unsubscribed';
    }

    /**
     * Retrieve the newsletter subscriber record for the currently authenticated user.
     */
    private function getCurrentSubscriber(): ?NewsletterSubscriber
    {
        return NewsletterSubscriber::where('email', Auth::user()->email)->first();
    }
}
