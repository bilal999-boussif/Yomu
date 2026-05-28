@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <header class="mb-8">
        <h1 class="yomu-section-title">Dashboard</h1>
        <p class="yomu-page-subtitle">Yomu platform overview</p>
    </header>

    <div class="yomu-admin-stat-grid">
        <article class="yomu-admin-stat-card">
            <div>
                <p class="yomu-admin-stat-label">Registered users</p>
                <p class="yomu-admin-stat-value">{{ number_format($totalUsers) }}</p>
            </div>
            <span class="yomu-admin-stat-icon"><i class="fa-solid fa-users"></i></span>
        </article>

        <article class="yomu-admin-stat-card">
            <div>
                <p class="yomu-admin-stat-label">Manga views</p>
                <p class="yomu-admin-stat-value">{{ number_format($totalMangaViews) }}</p>
            </div>
            <span class="yomu-admin-stat-icon"><i class="fa-solid fa-book-open"></i></span>
        </article>

        <article class="yomu-admin-stat-card yomu-admin-stat-card--cyan">
            <div>
                <p class="yomu-admin-stat-label">Anime views</p>
                <p class="yomu-admin-stat-value">{{ number_format($totalAnimeViews) }}</p>
            </div>
            <span class="yomu-admin-stat-icon"><i class="fa-solid fa-clapperboard"></i></span>
        </article>

        <article class="yomu-admin-stat-card">
            <div>
                <p class="yomu-admin-stat-label">Chapters read</p>
                <p class="yomu-admin-stat-value">{{ number_format($totalChapterViews) }}</p>
            </div>
            <span class="yomu-admin-stat-icon"><i class="fa-solid fa-file-lines"></i></span>
        </article>

        <article class="yomu-admin-stat-card yomu-admin-stat-card--cyan">
            <div>
                <p class="yomu-admin-stat-label">Episodes watched</p>
                <p class="yomu-admin-stat-value">{{ number_format($totalEpisodeViews) }}</p>
            </div>
            <span class="yomu-admin-stat-icon"><i class="fa-solid fa-play"></i></span>
        </article>

        <article class="yomu-admin-stat-card">
            <div>
                <p class="yomu-admin-stat-label">Active today</p>
                <p class="yomu-admin-stat-value">{{ number_format($activeToday) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($activeWeek) }} this week</p>
            </div>
            <span class="yomu-admin-stat-icon"><i class="fa-solid fa-bolt"></i></span>
        </article>
    </div>

    <section class="yomu-card-panel mt-8">
        <h2 class="yomu-section-title mb-4 text-lg">Quick actions</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.users.index') }}" class="yomu-btn gap-2">
                <i class="fa-solid fa-users"></i> Manage users
            </a>
            <a href="{{ route('admin.manga.index') }}" class="yomu-btn-outline gap-2">
                <i class="fa-solid fa-book"></i> Manga
            </a>
            <a href="{{ route('admin.anime.index') }}" class="yomu-btn-outline gap-2">
                <i class="fa-solid fa-tv"></i> Anime
            </a>
            <a href="{{ route('admin.statistics.index') }}" class="yomu-btn-outline gap-2">
                <i class="fa-solid fa-chart-line"></i> Statistics
            </a>
        </div>
        <p class="mt-4 text-sm text-slate-500">{{ number_format($newUsersWeek) }} new users in the last 7 days.</p>
    </section>
@endsection
