<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AnimeStreamService
{
    public function __construct(
        protected JikanService $jikan,
        protected ConsumetService $consumet,
        protected WeebCliService $weebCli,
        protected HiAnimeService $hiAnime,
    ) {}

    /** @return list<array<string, mixed>> */
    public function episodes(int $malId): array
    {
        return Cache::remember("anime_eps_v2_{$malId}", 3600, function () use ($malId) {
            $all = [];
            $page = 1;

            while ($page <= 3) {
                $response = $this->http()->get("https://api.jikan.moe/v4/anime/{$malId}/episodes", [
                    'page' => $page,
                ]);

                if (! $response->successful()) {
                    break;
                }

                $data = $response->json('data') ?? [];
                if ($data === []) {
                    break;
                }

                foreach ($data as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $num = (int) ($row['mal_id'] ?? 0);
                    if ($num <= 0) {
                        $num = count($all) + 1;
                    }
                    $all[] = [
                        'number' => $num,
                        'title' => (string) ($row['title'] ?? "Episode {$num}"),
                        'title_japanese' => $row['title_japanese'] ?? null,
                        'aired' => $row['aired'] ?? null,
                        'filler' => (bool) ($row['filler'] ?? false),
                        'consumet_id' => null,
                    ];
                }

                $hasNext = (bool) $response->json('pagination.has_next_page');
                if (! $hasNext) {
                    break;
                }
                $page++;
            }

            if ($all !== []) {
                if (count($all) <= 30) {
                    $this->mergeConsumetEpisodeIds($malId, $all);
                }

                return $all;
            }

            return $this->fallbackEpisodeList($malId);
        });
    }

    /**
     * @return array{
     *   episode: array<string, mixed>,
     *   stream_url: ?string,
     *   is_m3u8: bool,
     *   embed_url: string,
     *   provider: string,
     *   headers: array<string, string>
     * }
     */
    public function watchPayload(int $malId, int $episodeNumber, string $title, ?string $englishTitle = null): array
    {
        $cacheKey = "anime_watch_v2_{$malId}_{$episodeNumber}_".md5(strtolower("{$title}|{$englishTitle}"));

        return Cache::remember($cacheKey, 1800, function () use ($malId, $episodeNumber, $title, $englishTitle) {
            return $this->resolveWatchPayload($malId, $episodeNumber, $title, $englishTitle);
        });
    }

    /** @return array<string, mixed> */
    protected function resolveWatchPayload(int $malId, int $episodeNumber, string $title, ?string $englishTitle = null): array
    {
        $episodes = $this->episodes($malId);
        $episode = $this->findEpisode($episodes, $episodeNumber);

        $streamUrl = null;
        $isM3u8 = false;
        $provider = 'none';
        $headers = [];
        $embedUrl = null;

        if ($this->weebCli->isAvailable()) {
            try {
                $weeb = $this->weebCli->streamForTitle($this->preferredStreamTitle($title, $englishTitle), $episodeNumber);
                if ($weeb !== null && ! empty($weeb['stream_url'])) {
                    $streamUrl = $weeb['stream_url'];
                    $isM3u8 = $weeb['is_m3u8'];
                    $provider = $weeb['provider'];
                    $headers = $weeb['headers'];
                }
            } catch (\Throwable) {
                // Fall through to other providers.
            }
        }

        if ($streamUrl === null && $embedUrl === null) {
            $hi = $this->hiAnime->streamForTitle($title, $episodeNumber, $englishTitle);
            if ($hi !== null) {
                $streamUrl = $hi['stream_url'] ?? $streamUrl;
                $isM3u8 = $hi['is_m3u8'] ?? $isM3u8;
                $provider = $hi['provider'] ?? $provider;
                $embedUrl = $hi['embed_url'] ?? $embedUrl;
            }
        }

        if ($streamUrl === null && $embedUrl === null) {
            $consumetProvider = $this->consumet->streamEpisodeByTitle(
                $this->preferredStreamTitle($title, $englishTitle),
                $episodeNumber
            );
            if ($consumetProvider !== null) {
                $streamUrl = $consumetProvider['stream_url'];
                $isM3u8 = $consumetProvider['is_m3u8'];
                $provider = $consumetProvider['provider'];
                $headers = $consumetProvider['headers'];
            }
        }

        if ($streamUrl === null) {
            $consumetId = $episode['consumet_id'] ?? null;
            if (is_string($consumetId) && $consumetId !== '') {
                $watch = $this->consumet->episodeSources($consumetId, 'anilist');
                $streamUrl = $this->consumet->bestStreamUrl($watch);
                if ($streamUrl !== null) {
                    $provider = 'consumet';
                    $headers = is_array($watch['headers'] ?? null) ? $watch['headers'] : [];
                    $isM3u8 = str_contains($streamUrl, '.m3u8');
                }
            }
        }

        return [
            'episode' => $episode,
            'stream_url' => $streamUrl,
            'is_m3u8' => $isM3u8,
            'embed_url' => $embedUrl,
            'provider' => $provider,
            'headers' => $headers,
        ];
    }

    /** @param  list<array<string, mixed>>  $episodes */
    protected function preferredStreamTitle(string $title, ?string $englishTitle = null): string
    {
        $englishTitle = trim((string) $englishTitle);

        return $englishTitle !== '' ? $englishTitle : $title;
    }

    protected function findEpisode(array $episodes, int $number): array
    {
        foreach ($episodes as $ep) {
            if ((int) ($ep['number'] ?? 0) === $number) {
                return $ep;
            }
        }

        return [
            'number' => $number,
            'title' => "Episode {$number}",
            'consumet_id' => null,
        ];
    }

    /** @param  list<array<string, mixed>>  $episodes */
    protected function mergeConsumetEpisodeIds(int $malId, array &$episodes): void
    {
        $consumet = $this->consumet->animeByMalId($malId)
            ?? $this->consumet->searchAnime((string) ($this->jikan->anime($malId)['title'] ?? ''));

        if ($consumet === null) {
            return;
        }

        foreach ($consumet['episodes'] as $cEp) {
            $num = (int) ($cEp['number'] ?? 0);
            foreach ($episodes as &$ep) {
                if ((int) ($ep['number'] ?? 0) === $num) {
                    $ep['consumet_id'] = $cEp['id'];
                    if (! empty($cEp['title'])) {
                        $ep['title'] = $cEp['title'];
                    }
                }
            }
            unset($ep);
        }
    }

    /** @return list<array<string, mixed>> */
    protected function fallbackEpisodeList(int $malId): array
    {
        $anime = $this->jikan->anime($malId);
        $count = (int) ($anime['episodes'] ?? 0);
        if ($count <= 0) {
            $count = 12;
        }
        $count = min($count, 48);

        $out = [];
        for ($i = 1; $i <= $count; $i++) {
            $out[] = [
                'number' => $i,
                'title' => "Episode {$i}",
                'consumet_id' => null,
            ];
        }

        return $out;
    }

    protected function http()
    {
        $verify = app()->environment('local') ? false : (is_file($cacert = base_path('cacert.pem')) ? $cacert : true);

        return Http::timeout((int) config('yomu.jikan_timeout', 5))
            ->connectTimeout((int) config('yomu.jikan_connect_timeout', 3))
            ->withOptions(['verify' => $verify])
            ->retry(1, 150, throw: false);
    }
}
