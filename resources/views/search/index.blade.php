@extends('layouts.app')

@section('title', 'Search')

@section('content')
@php
    $items = $searchResult['items'] ?? [];
    $searchError = $searchResult['error'] ?? null;
    $searchCount = $searchResult['count'] ?? count($items);
    $searchSource = $searchResult['source'] ?? null;
@endphp
<div
    id="yomu-search-page"
    data-query="{{ $q }}"
    data-type="{{ $type }}"
    @if ($q !== '' && count($items) > 0) data-server-rendered="1" @endif
>
    <h1 class="yomu-section-title mb-6">Search</h1>

    <form action="{{ route('search') }}" method="get" class="mb-6 flex flex-wrap gap-3">
        <input type="search" name="q" value="{{ $q }}" placeholder="Title, author, genre…" class="yomu-input min-w-[200px] flex-1" autofocus autocomplete="off" />
        <select name="type" class="yomu-input w-auto">
            <option value="manga" @selected($type === 'manga')>Manga</option>
            <option value="anime" @selected($type === 'anime')>Anime</option>
        </select>
        <button type="submit" class="yomu-btn">Search</button>
    </form>

    <div class="mb-4 flex items-center gap-3" role="status" aria-live="polite">
        <p class="text-sm text-slate-400" data-search-meta>
            @if ($q === '')
                Enter a keyword to search {{ $type }}.
            @elseif ($searchError)
                {{ $searchError }}
            @elseif ($searchCount > 0)
                {{ $searchCount }} results for “{{ $q }}”@if ($searchSource) <span class="text-slate-600">via {{ $searchSource }}</span>@endif
            @else
                No {{ $type }} found for “{{ $q }}”.
            @endif
        </p>
        <span data-search-loading class="hidden inline-flex items-center gap-2 text-violet-400" aria-hidden="true">
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span class="text-sm font-medium">Loading…</span>
        </span>
    </div>

    <div
        data-search-error
        class="yomu-alert mb-6 {{ $searchError ? '' : 'hidden' }}"
        role="alert"
    >{{ $searchError }}</div>

    <div class="yomu-grid" data-search-grid @if ($q === '' || ($searchCount === 0 && ! $searchError)) hidden @endif>
        @if ($type === 'anime')
            @foreach ($items as $item)
                @include('partials.anime-card', ['anime' => $item])
            @endforeach
        @else
            @foreach ($items as $item)
                @include('partials.manga-card', ['manga' => $item])
            @endforeach
        @endif
    </div>

    @if ($q !== '' && $searchCount === 0 && ! $searchError)
        <p class="text-slate-500" data-search-empty>No {{ $type }} found. Try another spelling.</p>
    @endif
</div>
@endsection
