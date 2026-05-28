<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $playlists = $user->playlists()
            ->withCount('songs')
            ->select('id', 'name', 'description', 'cover_url', 'created_at')
            ->latest()
            ->get();
        $likedSongs = $user->likedSongs()
            ->select('id', 'song_id', 'title', 'artist', 'album', 'duration', 'image_url', 'created_at')
            ->latest()
            ->limit(50)
            ->get();

        return view('library.index', compact('playlists', 'likedSongs'));
    }
}
