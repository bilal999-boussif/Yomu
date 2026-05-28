<?php

namespace App\Http\Controllers;

use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AlbumController extends Controller
{
    public function __construct(protected MusicService $music) {}

    /** Instant shell */
    public function show(Request $request, string $slug): View
    {
        $name = urldecode($slug);
        $artist = (string) $request->get('artist', $name);

        return view('albums.show', [
            'name' => $name,
            'artist' => $artist,
            'slug' => $slug,
        ]);
    }

    public function feed(Request $request, string $slug): JsonResponse
    {
        $name = urldecode($slug);
        $artist = (string) $request->get('artist', $name);
        $query = (string) $request->get('q', "{$artist} {$name} album");
        $cacheKey = 'bmusic_album_'.md5(strtolower($query));
        $ttl = (int) config('music.cache_search', 86400);

        $tracks = Cache::remember($cacheKey, $ttl, function () use ($query, $artist, $name) {
            $tracks = $this->music->searchSongs($query, 25);
            if (empty($tracks)) {
                $tracks = $this->music->searchSongs($artist.' '.$name, 25);
            }

            return $tracks;
        });

        $cover = $tracks[0]['image_url'] ?? null;
        $totalDuration = array_sum(array_column($tracks, 'duration'));

        return response()->json([
            'tracks' => $tracks,
            'cover' => $cover,
            'totalDuration' => $totalDuration,
        ]);
    }
}
