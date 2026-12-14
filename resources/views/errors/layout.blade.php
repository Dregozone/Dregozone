{{--
    Shared shell for the error pages. Deliberately standalone: no Livewire, no Flux, no session,
    auth or database, so it still renders when those are what failed. Styles come from the built
    CSS when there is one, with a small inline fallback when there isn't.
--}}
@php
    $hasAssets = file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="theme-aurora dark h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#04060c">
    <title>@yield('code') · @yield('heading') · Anders Learmonth</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=space-grotesk:400,500,600|jetbrains-mono:400,500&display=swap" rel="stylesheet">
    @if ($hasAssets)
        @vite(['resources/css/app.css'])
    @else
        <style>
            body { margin: 0; min-height: 100vh; background: #04060c; color: #e7edf6; font-family: 'Space Grotesk', system-ui, sans-serif; }
            a { color: #3fe6c0; }
        </style>
    @endif
</head>

<body class="min-h-full bg-void font-display text-ink antialiased">
    <main id="main-content" class="relative mx-auto flex min-h-screen max-w-2xl flex-col justify-center px-6 py-20">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-80 bg-[radial-gradient(ellipse_at_top,rgb(63_230_192/0.14),transparent_70%)]"></div>

        <a href="/" class="mb-12 text-lg font-semibold tracking-[-0.02em] text-ink no-underline">
            <span class="aurora-gradient-text">Anders</span>Learmonth
        </a>

        <p class="font-mono text-sm text-glow-teal">error @yield('code')</p>
        <h1 class="mt-3 text-4xl font-semibold tracking-[-0.03em] text-ink sm:text-5xl">@yield('heading')</h1>
        <p class="mt-5 text-lg leading-relaxed text-mute">@yield('message')</p>

        @yield('extra')

        <nav aria-label="Site" class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm">
            <a href="/" class="text-ink underline decoration-edge underline-offset-4 hover:decoration-glow-teal">Home</a>
            <a href="/blog" class="text-ink underline decoration-edge underline-offset-4 hover:decoration-glow-teal">Blog</a>
            <a href="/projects" class="text-ink underline decoration-edge underline-offset-4 hover:decoration-glow-teal">Projects</a>
            <a href="/contact" class="text-ink underline decoration-edge underline-offset-4 hover:decoration-glow-teal">Contact</a>
        </nav>
    </main>
</body>

</html>
