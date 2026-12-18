{{-- Cookieless page-view counts (Cloudflare Web Analytics): production, public pages, token set. --}}
@if (\App\Support\CloudflareAnalytics::shouldLoadOn(request()))
    <script defer src="{{ \App\Support\CloudflareAnalytics::BEACON_URL }}" data-cf-beacon='@json(['token' => \App\Support\CloudflareAnalytics::token()])'></script>
@endif
