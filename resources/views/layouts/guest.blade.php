<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Yomu — @yield('title', 'Welcome')</title>
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/icone.png') }}">    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="yomu-body flex min-h-screen items-center justify-center px-4 py-12 antialiased text-slate-100">
    <div id="yomu-page-loader" class="yomu-page-loader" hidden aria-live="polite" aria-busy="false">
        <div class="yomu-page-loader-card">
            <i class="fa-solid fa-circle-notch fa-spin text-violet-400" aria-hidden="true"></i>
            <span data-loader-text>Loading…</span>
        </div>
    </div>
    <div class="yomu-bg-glow" aria-hidden="true"></div>
    <div class="relative w-full max-w-md">
        <a href="/" class="mb-8 block text-center">
            <span class="yomu-logo text-3xl font-extrabold">Yomu</span>
            <p class="mt-1 text-sm text-slate-400">Manga &amp; anime discovery</p>
        </a>
        <div class="yomu-auth-card">
            @yield('content')
        </div>
    </div>
    @stack('scripts')
</body>
</html>
