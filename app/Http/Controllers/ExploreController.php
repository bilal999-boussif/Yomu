<?php

namespace App\Http\Controllers;

use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function __construct(protected MusicService $music) {}

    /** Instant shell — content via /api/explore/feed */
    public function index(): View
    {
        $genres = [
            ['name' => 'Pop', 'query' => 'pop hits'],
            ['name' => 'Hip-Hop', 'query' => 'hip hop rap'],
            ['name' => 'Moroccan', 'query' => 'elgrandetoto stormy maroc'],
            ['name' => 'Arabic', 'query' => 'arabic hits'],
            ['name' => 'Rock', 'query' => 'rock music'],
            ['name' => 'Electronic', 'query' => 'electronic dance'],
        ];

        return view('explore.index', compact('genres'));
    }

    public function feed(): JsonResponse
    {
        $ttl = (int) config('music.cache_home', 86400);

        $data = Cache::remember('bmusic_explore_feed_v3', $ttl, function () {
            $pool = $this->music->searchSongs('trending new releases top charts 2025', 20);

            return [
                'newReleases' => array_slice($pool, 0, 12),
                'topCharts' => array_slice($pool, 0, 10),
                'featured' => array_slice($pool, 0, 8),
            ];
        });

        return response()->json($data);
    }
}
