{{-- Leads a visitor who came for the tool on to the rest of the site. --}}
@php $link = \App\Support\ToolFooterLink::resolve(); @endphp

<p class="mx-auto mt-12 max-w-5xl border-t border-edge pt-6 text-sm leading-relaxed text-mute">
    Made by Anders.
    See <a href="{{ route('now') }}" class="text-ink underline decoration-edge-strong underline-offset-4 transition-colors hover:text-glow-teal">what I'm working on now</a>@if ($link), or read <a href="{{ $link['url'] }}" class="text-ink underline decoration-edge-strong underline-offset-4 transition-colors hover:text-glow-teal">{{ $link['label'] }}</a>@endif.
</p>
