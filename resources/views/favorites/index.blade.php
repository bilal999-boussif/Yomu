@extends('layouts.app')

@section('title', 'Favorites')

@section('content')
<h1 class="yomu-section-title mb-8">Your favorites</h1>

@if ($mangaFavorites->isEmpty() && $animeFavorites->isEmpty())
    <div class="yomu-empty rounded-2xl p-12 text-center">
        <i class="fa-regular fa-heart mb-4 text-4xl text-violet-400"></i>
        <p class="text-slate-400">No favorites yet. Browse manga or anime and tap the heart icon.</p>
        <a href="{{ route('home') }}" class="yomu-btn mt-6 inline-flex">Explore</a>
    </div>
@else
    @if ($mangaFavorites->isNotEmpty())
        <h2 class="mb-4 text-lg font-semibold text-violet-300">Manga</h2>
        <div class="yomu-grid mb-10">
            @foreach ($mangaFavorites as $fav)
                @include('partials.manga-card', ['manga' => [
                    'id' => $fav->manga_id,
                    'title' => $fav->title,
                    'author' => $fav->author,
                    'cover_url' => $fav->cover_url,
                    'url' => route('manga.show', $fav->manga_id),
                ]])
            @endforeach
        </div>
        @if ($mangaFavorites->hasPages())
            <div class="mb-8">{{ $mangaFavorites->links() }}</div>
        @endif
    @endif

    @if ($animeFavorites->isNotEmpty())
        <h2 class="mb-4 text-lg font-semibold text-cyan-300">Anime</h2>
        <div class="yomu-grid">
            @foreach ($animeFavorites as $fav)
                @include('partials.anime-card', ['anime' => [
                    'mal_id' => $fav->anime_mal_id,
                    'title' => $fav->title,
                    'cover_url' => $fav->cover_url,
                    'url' => route('anime.show', $fav->anime_mal_id),
                ]])
            @endforeach
        </div>
        @if ($animeFavorites->hasPages())
            <div class="mt-4">{{ $animeFavorites->links() }}</div>
        @endif
    @endif
@endif
@endsection
