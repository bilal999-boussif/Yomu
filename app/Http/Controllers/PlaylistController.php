<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlaylistController extends Controller
{
    public function apiIndex(): JsonResponse
    {
        $playlists = auth()->user()->playlists()->select('id', 'name')->get();

        return response()->json(['playlists' => $playlists]);
    }

    public function show(Playlist $playlist): View
    {
        $this->authorizePlaylist($playlist);
        $pageSize = (int) config('music.playlist_page_size', 20);
        $totalSongs = $playlist->songs()->count();
        $tracks = $playlist->songs()
            ->orderBy('position')
            ->limit($pageSize)
            ->get()
            ->map(fn ($s) => $s->toPlayerArray())
            ->values()
            ->all();

        $hasMore = $totalSongs > $pageSize;

        return view('playlists.show', compact('playlist', 'tracks', 'hasMore', 'totalSongs', 'pageSize'));
    }

    public function songsPage(Playlist $playlist, Request $request): JsonResponse
    {
        $this->authorizePlaylist($playlist);
        $page = max(1, (int) $request->get('page', 2));
        $pageSize = (int) config('music.playlist_page_size', 20);
        $offset = ($page - 1) * $pageSize;

        $songs = $playlist->songs()
            ->orderBy('position')
            ->offset($offset)
            ->limit($pageSize)
            ->get()
            ->map(fn ($s) => $s->toPlayerArray());

        $total = $playlist->songs()->count();

        return response()->json([
            'songs' => $songs,
            'has_more' => ($offset + $pageSize) < $total,
            'page' => $page,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $playlist = auth()->user()->playlists()->create($validated);

        if ($request->wantsJson()) {
            return response()->json(['playlist' => $playlist]);
        }

        return redirect()->route('playlists.show', $playlist)->with('status', 'Playlist created.');
    }

    public function addSong(Request $request, Playlist $playlist): JsonResponse
    {
        $this->authorizePlaylist($playlist);

        $validated = $request->validate([
            'song_id' => ['required', 'string'],
            'title' => ['required', 'string'],
            'artist' => ['nullable', 'string'],
            'album' => ['nullable', 'string'],
            'duration' => ['nullable', 'integer'],
            'image_url' => ['nullable', 'string'],
        ]);

        $exists = $playlist->songs()->where('song_id', $validated['song_id'])->exists();
        if ($exists) {
            return response()->json(['message' => 'Already in playlist'], 422);
        }

        $position = (int) $playlist->songs()->max('position') + 1;
        $song = $playlist->songs()->create([...$validated, 'position' => $position]);

        return response()->json(['song' => $song]);
    }

    public function removeSong(Playlist $playlist, string $songId): JsonResponse
    {
        $this->authorizePlaylist($playlist);
        $playlist->songs()->where('song_id', $songId)->delete();

        return response()->json(['ok' => true]);
    }

    protected function authorizePlaylist(Playlist $playlist): void
    {
        abort_unless($playlist->user_id === auth()->id(), 403);
    }
}
