@extends('admin.layouts.app')

@section('title', 'Statistics')

@section('content')
    @php
        $maxReg = max(1, collect($registrations7)->max('count') ?: 1);
        $maxActive = max(1, collect($dailyActive)->max('count') ?: 1);
    @endphp

    <header class="mb-8">
        <h1 class="yomu-section-title">Statistics</h1>
        <p class="yomu-page-subtitle">Charts and popular content</p>
    </header>

    <div class="yomu-admin-stat-grid yomu-admin-stat-grid--charts">
        <section class="yomu-card-panel min-w-0 overflow-hidden">
            <h2 class="mb-4 text-lg font-bold text-white">Registrations (7 days)</h2>
            <div class="yomu-bar-chart-scroll">
                <div class="yomu-bar-chart">
                    @foreach ($registrations7 as $row)
                        <div class="yomu-bar-chart-item">
                            <div class="yomu-bar" style="height: {{ max(4, ($row['count'] / $maxReg) * 100) }}%"></div>
                            <span class="yomu-bar-label">{{ $row['label'] }}</span>
                            <span class="yomu-bar-value">{{ $row['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="yomu-card-panel min-w-0 overflow-hidden">
            <h2 class="mb-4 text-lg font-bold text-white">Daily active users (7 days)</h2>
            <div class="yomu-bar-chart-scroll">
                <div class="yomu-bar-chart">
                    @foreach ($dailyActive as $row)
                        <div class="yomu-bar-chart-item">
                            <div class="yomu-bar yomu-bar--cyan" style="height: {{ max(4, ($row['count'] / $maxActive) * 100) }}%"></div>
                            <span class="yomu-bar-label">{{ $row['label'] }}</span>
                            <span class="yomu-bar-value">{{ $row['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <div class="yomu-admin-stat-grid mt-8">
        <section class="yomu-card-panel">
            <h2 class="mb-4 text-lg font-bold text-white">Top manga</h2>
            <ul class="yomu-rank-list">
                @forelse ($topManga as $i => $item)
                    <li>
                        <span class="yomu-rank-num">{{ $i + 1 }}</span>
                        <span class="yomu-rank-title">{{ $item->title ?? $item->manga_id ?? 'Unknown' }}</span>
                        <span class="yomu-rank-count">{{ number_format($item->view_count ?? 0) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No data yet</li>
                @endforelse
            </ul>
        </section>

        <section class="yomu-card-panel">
            <h2 class="mb-4 text-lg font-bold text-white">Top anime</h2>
            <ul class="yomu-rank-list">
                @forelse ($topAnime as $i => $item)
                    <li>
                        <span class="yomu-rank-num">{{ $i + 1 }}</span>
                        <span class="yomu-rank-title">{{ $item->title ?? 'Anime' }}</span>
                        <span class="yomu-rank-count">{{ number_format($item->view_count ?? 0) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No data yet</li>
                @endforelse
            </ul>
        </section>
    </div>

@endsection
