@extends('layouts.app')

@section('title', 'Your Library')

@section('content')
<div class="bmusic-fade-in space-y-10">
    <div>
        <h1 class="text-3xl font-bold">Your Library</h1>
        <p class="mt-1 text-white/45">Playlists and liked songs</p>
    </div>

    <section>
        <div class="mb-5 flex items-center justify-between">
            <h2 class="bmusic-section-title mb-0">Playlists</h2>
            <button @click="createPlaylistOpen = true" class="bmusic-btn-primary text-sm">
                <i class="fa-solid fa-plus mr-1"></i> New playlist
            </button>
        </div>
        @if ($playlists->isEmpty())
            <div class="bmusic-card py-12 text-center text-white/45">
                <i class="fa-solid fa-list mb-3 text-3xl"></i>
                <p>No playlists yet. Create your first one!</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($playlists as $playlist)
                    <a href="{{ route('playlists.show', $playlist) }}" class="bmusic-card group block p-3">
                        <div class="mb-3 flex aspect-square items-center justify-center rounded-xl bg-gradient-to-br from-raspberry/40 to-space-blue-lighter">
                            <i class="fa-solid fa-music text-4xl text-white/60"></i>
                        </div>
                        <p class="truncate font-semibold group-hover:text-raspberry">{{ $playlist->name }}</p>
                        <p class="text-xs text-white/45">{{ $playlist->songs_count }} songs</p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section>
        <h2 class="bmusic-section-title">Liked Songs</h2>
        @if ($likedSongs->isEmpty())
            <div class="bmusic-card py-12 text-center text-white/45">
                <i class="fa-solid fa-heart mb-3 text-3xl text-raspberry/50"></i>
                <p>Songs you like will appear here.</p>
            </div>
        @else
            @include('partials.track-list', ['tracks' => $likedSongs])
        @endif
    </section>
</div>
@endsection
