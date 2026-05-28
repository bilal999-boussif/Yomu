<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Yomu @hasSection('title') — @yield('title') @endif</title>
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/icone.png') }}">    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="yomu-body min-h-full antialiased text-slate-100">
    <div class="yomu-bg-glow" aria-hidden="true"></div>

    <div id="yomu-page-loader" class="yomu-page-loader" hidden aria-live="polite" aria-busy="false">
        <div class="yomu-page-loader-card">
            <i class="fa-solid fa-circle-notch fa-spin text-violet-400" aria-hidden="true"></i>
            <span data-loader-text>Loading…</span>
        </div>
    </div>

    @include('partials.nav')

    <main class="yomu-main mx-auto w-full max-w-7xl px-4 py-8 md:px-8">
        @if (session('status'))
            <div class="yomu-alert mb-6">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>

    <footer class="yomu-footer border-t border-white/5 py-6 text-center text-sm text-slate-600">
        &copy; {{ date('Y') }} Yomu — Developed by Bilal
    </footer>
    @stack('scripts')
</body>
</html>
