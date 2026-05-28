@extends('layouts.app')

@section('title', 'Anime')

@section('content')
<h1 class="yomu-section-title mb-2">Popular anime</h1>
<p class="mb-8 text-slate-400">Top series from MyAnimeList via Jikan API</p>

<div class="yomu-grid">
    @forelse ($anime as $item)
        @include('partials.anime-card', ['anime' => $item])
    @empty
        <p class="col-span-full text-slate-500">Could not load anime.</p>
    @endforelse
</div>
@endsection
