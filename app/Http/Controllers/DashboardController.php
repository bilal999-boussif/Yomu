<?php

namespace App\Http\Controllers;

use App\Models\RecentlyPlayedSong;
use App\Services\MusicApiService;
use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected MusicService $music,
        protected MusicApiService $musicApi,
    ) {}

    /** Instant page load — music sections load via /api/home/feed */
    public function index(): View
    {
        $moods = ['Chill', 'Workout', 'Focus', 'Party', 'Rap', 'Rock', 'Electronic', 'Sleep', 'Jazz', 'Moroccan', 'Arabic'];

        $moodQueries = [
            'Chill' => 'chill lofi music',
            'Workout' => 'workout music',
            'Focus' => 'focus study music',
            'Party' => 'party hits',
            'Rap' => 'rap music',
            'Rock' => 'rock music',
            'Electronic' => 'electronic dance music',
            'Sleep' => 'sleep relaxing music',
            'Jazz' => 'jazz music',
            'Moroccan' => 'moroccan rap chaabi',
            'Arabic' => 'arabic hits',
        ];

        $country = trim((string) (auth()->user()->country ?? 'Morocco')) ?: 'Morocco';
        $isMorocco = strcasecmp($country, 'Morocco') === 0 || strcasecmp($country, 'MA') === 0;
        $suggestionsSectionCountry = $isMorocco ? 'Morocco' : $country;

        $countrySuggestions = $isMorocco
            ? ($this->musicApi->moroccoFeatured(8) ?: $this->music->moroccoHomeCatalog(8))
            : [];

        return view('dashboard', [
            'moods' => $moods,
            'moodQueries' => $moodQueries,
            'suggestionsSectionCountry' => $suggestionsSectionCountry,
            'countrySuggestions' => $countrySuggestions,
        ]);
    }

    public function feed(): JsonResponse
    {
        $country = trim((string) (auth()->user()->country ?? 'Morocco')) ?: 'Morocco';
        $isMorocco = strcasecmp($country, 'Morocco') === 0 || strcasecmp($country, 'MA') === 0;

        $ttl = min(3600, (int) config('music.cache_home', 86400));
        $cacheKey = 'bmusic_home_feed_'.md5(strtolower($country)).'_v11';

        $countrySuggestions = $isMorocco
            ? ($this->musicApi->moroccoFeatured(8) ?: $this->music->moroccoHomeCatalog(8))
            : [];

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $cached['countrySuggestions'] = $countrySuggestions !== []
                ? $countrySuggestions
                : ($cached['countrySuggestions'] ?? []);
            $cached['recentlyPlayed'] = $this->recentlyPlayedFromDb();

            return response()->json($cached);
        }

        $trendingNow = $this->musicApi->homeTracks(6);
        if ($trendingNow === []) {
            $trendingNow = $isMorocco
                ? array_slice($this->music->moroccoHomeCatalog(12), 0, 6)
                : array_slice($this->music->searchSongs('top songs 2025', 6, true), 0, 6);
        }

        $recommended = $this->musicApi->searchSongs('recommended for you', 8);
        if ($recommended === []) {
            $recommended = $countrySuggestions !== [] ? $countrySuggestions : $trendingNow;
        }

        $data = [
            'countrySuggestions' => $countrySuggestions,
            'trendingNow' => $trendingNow,
            'recommended' => array_slice($recommended, 0, 8),
            'recentlyPlayed' => $this->recentlyPlayedFromDb(),
            'recentSeed' => $countrySuggestions !== [] ? $countrySuggestions : $trendingNow,
        ];

        Cache::put($cacheKey, $data, $ttl);

        return response()->json($data);
    }

    /** @return list<array<string, mixed>> */
    protected function recentlyPlayedFromDb(): array
    {
        return RecentlyPlayedSong::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('played_at')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->song_id,
                'title' => $row->title,
                'artist' => $row->artist,
                'image_url' => $row->image_url,
                'duration' => $row->duration,
                'duration_formatted' => $row->duration > 0
                    ? sprintf('%d:%02d', intdiv($row->duration, 60), $row->duration % 60)
                    : '—',
            ])
            ->all();
    }
}
