<div class="aurora-glass rounded-2xl p-5" data-newsletter-send-panel>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="font-mono text-xs uppercase tracking-widest text-glow-cyan">Newsletter</p>
            <p class="mt-1 text-sm text-mute">
                @if ($existingSend)
                    @if ($existingSend->status === 'sent')
                        Sent to {{ number_format($existingSend->recipients_count) }} {{ Str::plural('subscriber', $existingSend->recipients_count) }} on {{ $existingSend->sent_at->timezone('Europe/London')->format('j M Y, H:i') }}.
                    @else
                        Send {{ $existingSend->status }} ({{ $existingSend->created_at->timezone('Europe/London')->format('j M Y, H:i') }}).
                    @endif
                @elseif (! $isPublished)
                    Publish this post to send it to subscribers. You can send yourself a test now.
                @else
                    Email this post to {{ number_format($subscriberCount) }} confirmed {{ Str::plural('subscriber', $subscriberCount) }}.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="sendTest" wire:loading.attr="disabled"
                class="rounded-full border border-edge-strong bg-white/5 px-4 py-2 text-sm font-medium text-ink transition-colors hover:border-glow-teal/50 disabled:opacity-50">
                Send test to me
            </button>
            <button type="button" wire:click="sendToSubscribers" wire:loading.attr="disabled"
                wire:confirm="Send “{{ $post->title }}” to {{ $subscriberCount }} {{ Str::plural('subscriber', $subscriberCount) }}? This can't be undone."
                @disabled(! $isPublished || $existingSend || $subscriberCount === 0)
                class="aurora-button rounded-full px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-40">
                Send to {{ number_format($subscriberCount) }} {{ Str::plural('subscriber', $subscriberCount) }}
            </button>
        </div>
    </div>

    @if ($notice)
        <p class="mt-3 text-sm text-glow-teal" role="status">{{ $notice }}</p>
    @endif
    @if ($error)
        <p class="mt-3 text-sm text-rose-300" role="alert">{{ $error }}</p>
    @endif
</div>
