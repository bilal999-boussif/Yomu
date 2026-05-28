<?php

namespace App\Http\Controllers;

use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class RadioController extends Controller
{
    public function __construct(protected MusicService $music) {}

    public function index(): View
    {
        $stations = [
            ['name' => 'BMusic Trending', 'query' => 'trending hits', 'color' => 'from-raspberry to-orange-600'],
            ['name' => 'Chill Vibes', 'query' => 'chill lofi radio', 'color' => 'from-blue-600 to-cyan-500'],
            ['name' => 'Workout Energy', 'query' => 'workout music', 'color' => 'from-purple-600 to-pink-500'],
            ['name' => 'Arabic Gold', 'query' => 'arabic hits radio', 'color' => 'from-amber-600 to-yellow-500'],
            ['name' => 'Moroccan Mix', 'query' => 'moroccan rap chaabi', 'color' => 'from-emerald-600 to-teal-500'],
            ['name' => 'Night Drive', 'query' => 'night drive synthwave', 'color' => 'from-indigo-700 to-violet-600'],
        ];

        return view('radio.index', compact('stations'));
    }

    public function feed(): JsonResponse
    {
        $ttl = (int) config('music.cache_home', 86400);

        $data = Cache::remember('bmusic_radio_feed_v3', $ttl, function () {
            $trending = $this->music->searchSongs('trending hits moroccan arabic 2025', 20);
            $moroccan = $this->music->searchSongs('Stormy ElGrandeToto moroccan rap', 6);
            $chill = $this->music->searchSongs('chill lofi radio', 6);

            return [
                'trending' => $trending,
                'stationTracks' => [
                    'BMusic Trending' => array_slice($trending, 0, 6),
                    'Moroccan Mix' => $moroccan,
                    'Chill Vibes' => $chill,
                ],
            ];
        });

        return response()->json($data);
    }
}
