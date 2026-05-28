<?php

namespace App\Http\Controllers;

use App\Models\AnimeFavorite;
use App\Models\RecentlyViewedAnime;
use App\Services\AnalyticsService;
use App\Services\AnimeStreamService;
use App\Services\JikanService;
use Illuminate\View\View;

class AnimeController extends Controller
{
    public function __construct(
        protected JikanService $jikan,
        protected AnimeStreamService $stream,
        protected AnalyticsService $analytics,
    ) {}

    public function index(): View
    {
        $anime = $this->jikan->topAnime(24);

        return view('anime.index', compact('anime'));
    }

    public function show(int $id): View
    {
        $anime = $this->jikan->anime($id);
        abort_if($anime === null, 404);

        $episodes = $this->stream->episodes($id);

        $isFavorite = auth()->check() && AnimeFavorite::query()
            ->where('user_id', auth()->id())
            ->where('anime_mal_id', $id)
            ->exists();

        return view('anime.show', compact('anime', 'episodes', 'isFavorite'));
    }

    public function watch(int $id, int $episode): View
    {
        $anime = $this->jikan->anime($id);
        abort_if($anime === null, 404);
        abort_unless($this->analytics->isAnimeAccessible(auth()->user(), $id), 404);

        $episodes = $this->stream->episodes($id);
        abort_if($episodes === [], 404);

        $this->analytics->recordAnimeView(
            auth()->user(),
            $id,
            $episode,
            (string) $anime['title'],
            $anime['cover_url'] ?? null,
        );

        $watch = $this->stream->watchPayload(
            $id,
            $episode,
            (string) $anime['title'],
            is_string($anime['title_english'] ?? null) ? $anime['title_english'] : null,
        );

        $prev = $episode > 1 ? $episode - 1 : null;
        $maxEp = (int) ($episodes[array_key_last($episodes)]['number'] ?? $episode);
        $next = $episode < $maxEp ? $episode + 1 : null;

        if (auth()->check()) {
            RecentlyViewedAnime::query()->updateOrCreate(
                [
                    'user_id' => auth()->id(),
                    'anime_mal_id' => $id,
                ],
                [
                    'episode_number' => $episode,
                    'title' => $anime['title'],
                    'cover_url' => $anime['cover_url'],
                    'episode_title' => $watch['episode']['title'] ?? "Episode {$episode}",
                    'viewed_at' => now(),
                ]
            );
        }

        return view('anime.watch', [
            'anime' => $anime,
            'episodes' => $episodes,
            'episodeNumber' => $episode,
            'episode' => $watch['episode'],
            'streamUrl' => $watch['stream_url'],
            'isM3u8' => $watch['is_m3u8'],
            'embedUrl' => $watch['embed_url'],
            'provider' => $watch['provider'],
            'prevEpisode' => $prev,
            'nextEpisode' => $next,
        ]);
    }
}
