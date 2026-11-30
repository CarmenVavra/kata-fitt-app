@props(['title' => null])
@php
    // Server-Theme hat für angemeldete Nutzerinnen Vorrang; Gäste nutzen localStorage (Standard: Dark)
    $serverTheme = auth()->user()?->theme;
    $theme = $serverTheme ?? 'dark';
@endphp
<!DOCTYPE html>
<html lang="de" data-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth
        <meta name="settings-url" content="{{ route('profile.settings') }}">
    @endauth
    <meta name="theme-color" content="{{ $theme === 'light' ? '#F8FAFC' : '#0F1117' }}">
    <meta name="description" content="KataFit – Karate, Kraft & Dehnen für zu Hause. Ein Vorschlag pro Tag, ein großer Button.">
    <title>{{ $title ? $title.' · ' : '' }}KataFit</title>

    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('app-icons/katafit.svg').'?v=2' }}">
    <link rel="apple-touch-icon" href="{{ asset('app-icons/katafit-180.png').'?v=2' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    {{-- Theme vor dem ersten Rendern setzen (kein Flackern) --}}
    <script>
        (function () {
            var d = document.documentElement, s = @json($serverTheme), t;
            try {
                if (s) { localStorage.setItem('katafit-theme', s); t = s; }
                else { t = localStorage.getItem('katafit-theme') || 'dark'; }
            } catch (e) { t = s || 'dark'; }
            d.dataset.theme = t === 'light' ? 'light' : 'dark';
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body {{ $attributes }}>
    <a href="#inhalt" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-brand focus:px-4 focus:py-3 focus:text-white">Zum Inhalt springen</a>
    {{ $slot }}
</body>
</html>
