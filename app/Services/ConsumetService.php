<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsumetService
{
    protected string $base;

    protected int $timeout = 25;

    public function __construct()
    {
        $this->base = rtrim((string) config('yomu.consumet_url', 'https://api.consumet.org'), '/');
        $this->timeout = (int) config('yomu.consumet_timeout', 15);
    }

    /**
     * @return array{anilist_id: int, episodes: list<array<string, mixed>>}|null
     */
    public function animeByMalId(int $malId): ?array
    {
        return Cache::remember("consumet_mal_{$malId}", 3600, function () use ($malId) {
            $response = $this->http()->get("{$this->base}/meta/mal/info/{$malId}");

            if ($response->successful()) {
                return $this->mapInfo($response->json());
            }

            return null;
        });
    }

    /**
     * @return array{anilist_id: int, episodes: list<array<string, mixed>>}|null
     */
    public function animeByAnilistId(int $anilistId): ?array
    {
        return Cache::remember("consumet_anilist_{$anilistId}", 3600, function () use ($anilistId) {
            $response = $this->http()->get("{$this->base}/meta/anilist/info/{$anilistId}");

            if ($response->successful()) {
                return $this->mapInfo($response->json());
            }

            return null;
        });
    }

    /**
     * Search anime list via Consumet Anilist (fallback for Jikan).
     *
     * @return list<array<string, mixed>>
     */
    public function searchAnimeList(string $query, int $limit = 24): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'consumet_anilist_search_'.md5(strtolower($query)).'_'.$limit;

        return Cache::remember($cacheKey, (int) config('yomu.search_cache_ttl', 3600), function () use ($query, $limit) {
            try {
                $response = $this->http()->get("{$this->base}/meta/anilist/".rawurlencode($query));

                if (! $response->successful()) {
                    Log::debug('Consumet anilist search failed', ['status' => $response->status(), 'query' => $query]);

                    return [];
                }

                $results = $response->json('results') ?? [];
                if (! is_array($results)) {
                    return [];
                }

                $out = [];
                foreach (array_slice($results, 0, $limit) as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $mapped = $this->mapSearchResult($row);
                    if ($mapped !== null) {
                        $out[] = $mapped;
                    }
                }

                return $out;
            } catch (\Throwable $e) {
                Log::debug('Consumet anilist search exception', ['query' => $query, 'error' => $e->getMessage()]);

                return [];
            }
        });
    }

    /** @param  array<string, mixed>  $row */
    protected function mapSearchResult(array $row): ?array
    {
        $malId = (int) ($row['malId'] ?? $row['idMal'] ?? 0);
        if ($malId <= 0) {
            return null;
        }

        $titleData = $row['title'] ?? [];
        $title = 'Unknown';
        if (is_array($titleData)) {
            $title = (string) ($titleData['english'] ?? $titleData['romaji'] ?? $titleData['userPreferred'] ?? reset($titleData) ?: 'Unknown');
        } elseif (is_string($titleData)) {
            $title = $titleData;
        }

        $cover = (string) ($row['image'] ?? $row['cover'] ?? $row['poster'] ?? '');
        if ($cover === '' && is_array($row['image'] ?? null)) {
            $cover = (string) ($row['image']['large'] ?? $row['image']['medium'] ?? '');
        }

        return [
            'mal_id' => $malId,
            'title' => $title,
            'cover_url' => $cover !== '' ? $cover : 'https://ui-avatars.com/api/?name='.urlencode($title).'&background=0c1929&color=38bdf8&size=512',
            'score' => $row['rating'] ?? $row['score'] ?? null,
            'episodes' => $row['episodes'] ?? '?',
            'status' => $row['status'] ?? 'Unknown',
            'url' => route('anime.show', $malId),
        ];
    }

    /** @return array{anilist_id: int, episodes: list<array<string, mixed>>}|null */
    public function searchAnime(string $title): ?array
    {
        $title = trim($title);
        if ($title === '') {
            return null;
        }

        return Cache::remember('consumet_search_'.md5(strtolower($title)), 3600, function () use ($title) {
            $response = $this->http()->get("{$this->base}/meta/anilist/".rawurlencode($title));

            if (! $response->successful()) {
                return null;
            }

            $results = $response->json('results') ?? $response->json();
            $first = is_array($results) ? ($results[0] ?? null) : null;
            if (! is_array($first)) {
                return null;
            }

            $id = (int) ($first['id'] ?? 0);
            if ($id <= 0) {
                return null;
            }

            return $this->animeByAnilistId($id);
        });
    }

    /** @return array{sources: list<array<string, mixed>>, headers?: array<string, string>}|null */
    public function episodeSources(string $episodeId, string $provider = 'anilist'): ?array
    {
        return Cache::remember("consumet_watch_{$provider}_{$episodeId}", 1800, function () use ($episodeId, $provider) {
            $path = $provider === 'mal'
                ? "{$this->base}/meta/mal/watch/{$episodeId}"
                : "{$this->base}/meta/anilist/watch/{$episodeId}";

            $response = $this->http()->get($path);

            if (! $response->successful()) {
                Log::debug('Consumet watch failed', ['status' => $response->status(), 'episode' => $episodeId]);

                return null;
            }

            $sources = $response->json('sources') ?? [];
            if (! is_array($sources) || $sources === []) {
                return null;
            }

            return [
                'sources' => $sources,
                'headers' => is_array($response->json('headers')) ? $response->json('headers') : [],
            ];
        });
    }

    /**
     * Stream via Consumet anime providers (/anime/hianime, etc.).
     *
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    public function streamEpisodeByTitle(string $title, int $episodeNumber): ?array
    {
        $title = trim($title);
        if ($title === '') {
            return null;
        }

        $cacheKey = 'consumet_provider_stream_'.md5(strtolower("{$title}_{$episodeNumber}"));

        return Cache::remember($cacheKey, 1800, function () use ($title, $episodeNumber) {
            foreach (config('yomu.consumet_anime_providers', ['hianime', 'animekai']) as $provider) {
                $stream = $this->tryAnimeProvider($provider, $title, $episodeNumber);
                if ($stream !== null) {
                    return $stream;
                }
            }

            return null;
        });
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    protected function tryAnimeProvider(string $provider, string $title, int $episodeNumber): ?array
    {
        try {
            $search = $this->http()->get("{$this->base}/anime/{$provider}/".rawurlencode($title));
            if (! $search->successful()) {
                return null;
            }

            $results = $search->json('results') ?? [];
            $first = is_array($results) ? ($results[0] ?? null) : null;
            if (! is_array($first)) {
                return null;
            }

            $animeId = $first['id'] ?? null;
            if (! is_string($animeId) || $animeId === '') {
                return null;
            }

            $info = $this->http()->get("{$this->base}/anime/{$provider}/info", ['id' => $animeId]);
            if (! $info->successful()) {
                return null;
            }

            $episodes = $info->json('episodes') ?? [];
            if (! is_array($episodes) || $episodes === []) {
                return null;
            }

            $episodeId = null;
            foreach ($episodes as $ep) {
                if (! is_array($ep)) {
                    continue;
                }
                if ((int) ($ep['number'] ?? 0) === $episodeNumber) {
                    $episodeId = $ep['id'] ?? null;
                    break;
                }
            }

            if ($episodeId === null && isset($episodes[$episodeNumber - 1]) && is_array($episodes[$episodeNumber - 1])) {
                $episodeId = $episodes[$episodeNumber - 1]['id'] ?? null;
            }

            if (! is_string($episodeId) || $episodeId === '') {
                return null;
            }

            $watch = $this->http()->get("{$this->base}/anime/{$provider}/watch/".rawurlencode($episodeId));
            if (! $watch->successful()) {
                return null;
            }

            $url = $this->bestStreamUrl([
                'sources' => $watch->json('sources') ?? [],
                'headers' => $watch->json('headers') ?? [],
            ]);

            if ($url === null) {
                return null;
            }

            return [
                'stream_url' => $url,
                'is_m3u8' => str_contains($url, '.m3u8'),
                'headers' => is_array($watch->json('headers')) ? $watch->json('headers') : [],
                'provider' => 'consumet-'.$provider,
            ];
        } catch (\Throwable $e) {
            Log::debug('Consumet anime provider failed', [
                'provider' => $provider,
                'title' => $title,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /** Pick best playable URL from Consumet sources. */
    public function bestStreamUrl(?array $watchPayload): ?string
    {
        if ($watchPayload === null) {
            return null;
        }

        $sources = $watchPayload['sources'] ?? [];
        if (! is_array($sources)) {
            return null;
        }

        $mp4 = null;
        $m3u8 = null;

        foreach ($sources as $source) {
            if (! is_array($source)) {
                continue;
            }
            $url = $source['url'] ?? null;
            if (! is_string($url) || $url === '') {
                continue;
            }
            $isM3u8 = ! empty($source['isM3U8']);
            if ($isM3u8 && $m3u8 === null) {
                $m3u8 = $url;
            }
            if (! $isM3u8 && $mp4 === null) {
                $mp4 = $url;
            }
        }

        return $mp4 ?? $m3u8;
    }

    /** @param  array<string, mixed>|null  $data */
    /** @return array{anilist_id: int, episodes: list<array<string, mixed>>}|null */
    protected function mapInfo(?array $data): ?array
    {
        if (! is_array($data)) {
            return null;
        }

        $anilistId = (int) ($data['id'] ?? 0);
        $episodes = [];

        foreach ($data['episodes'] ?? [] as $index => $ep) {
            if (! is_array($ep)) {
                continue;
            }
            $number = (int) ($ep['number'] ?? ($index + 1));
            $episodes[] = [
                'number' => $number,
                'id' => (string) ($ep['id'] ?? $number),
                'title' => (string) ($ep['title'] ?? "Episode {$number}"),
                'description' => (string) ($ep['description'] ?? ''),
            ];
        }

        return [
            'anilist_id' => $anilistId,
            'episodes' => $episodes,
        ];
    }

    protected function http()
    {
        $verify = app()->environment('local') ? false : (is_file($cacert = base_path('cacert.pem')) ? $cacert : true);

        return Http::timeout($this->timeout)
            ->withOptions(['verify' => $verify])
            ->retry(1, 300, throw: false);
    }
}
