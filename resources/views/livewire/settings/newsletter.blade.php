<section class="pb-24">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Newsletter')" :subheading="__('Manage your newsletter subscription')">
        <div class="my-6 w-full space-y-6">
            <flux:radio.group 
                wire:model="subscriptionStatus" 
                wire:change="updateSubscriptionStatus"
                label="Subscription status"
                variant="cards" 
                class="max-sm:flex-col"
            >
                <flux:radio value="subscribed" label="Subscribed" description="Receive occasional blog updates and newsletters." checked />
                <flux:radio value="unsubscribed" label="Unsubscribed" description="No newsletter emails will be sent to you." />
            </flux:radio.group>

            <flux:text>{{ config('newsletter.frequency') }}</flux:text>

            @if ($pendingConfirmation)
                <flux:text class="font-medium !text-amber-600 dark:!text-amber-400">
                    {{ __('Almost there: check your inbox for a link to confirm your address. Nothing is sent until you do.') }}
                </flux:text>
            @endif

            @if ($saved)
                <flux:text class="font-medium !text-green-600 dark:!text-green-400">
                    {{ __('Your subscription preference has been saved.') }}
                </flux:text>
            @endif
        </div>
    </x-settings.layout>
</section>
