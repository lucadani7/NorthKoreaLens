<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        {{-- One address per language: tell search engines which pages are the same page in another language. --}}
        @if ($alternates = \App\Support\LocaleAlternates::forRequest(request()))
            <link rel="canonical" href="{{ $alternates['canonical'] }}">
            @foreach ($alternates['alternates'] as $code => $url)
                <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
            @endforeach
            <link rel="alternate" hreflang="x-default" href="{{ $alternates['default'] }}">
        @endif

        {{-- Feed readers and browsers find the RSS feeds from here. --}}
        <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }}" href="{{ route('rss', ['locale' => app()->getLocale()]) }}">
        @if (request()->routeIs('propaganda.rodong-rewind'))
            <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} — RodongRewind" href="{{ route('propaganda.rodong-rewind-rss', ['locale' => app()->getLocale()]) }}">
        @endif
        @if (request()->routeIs('home') && ($rssCategory = request()->string('category')->toString()) !== '')
            <link rel="alternate" type="application/rss+xml" title="{{ config('app.name') }} — {{ $rssCategory }}" href="{{ route('rss', ['locale' => app()->getLocale(), 'category' => $rssCategory]) }}">
        @endif

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
