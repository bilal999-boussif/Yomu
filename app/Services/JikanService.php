<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class JikanService
{
    protected string $base = 'https://api.jikan.moe/v4';

    protected int $timeout;

    protected int $connectTimeout;

    public function __construct()
    {
        $this->timeout = (int) config('yomu.jikan_timeout', 8);
        $this->connectTimeout = (int) config('yomu.jikan_connect_timeout', 4);
    }

    /** @return list<array<string, mixed>> */
    public function topAnime(int $limit = 12): array
    {
        return Cache::remember("jikan_top_{$limit}", 3600, function () use ($limit) {
            $response = $this->http()->get("{$this->base}/top/anime", ['limit' => $limit]);

            if (! $response->successful()) {
                return [];
            }

            return array_map(
                fn ($row) => $this->mapAnime($row),
                array_filter($response->json('data') ?? [], 'is_array')
            );
        });
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query, int $limit = 20): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'jikan_search_v2_'.md5(strtolower($query)).'_'.$limit;

        $ttl = (int) config('yomu.search_cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($query, $limit, $cacheKey) {
            $response = $this->http()->get("{$this->base}/anime", ['q' => $query, 'limit' => $limit]);

            if (! $response->successful()) {
                return $this->staleAnimeSearch($cacheKey);
            }

            $results = array_map(
                fn ($row) => $this->mapAnime($row),
                array_filter($response->json('data') ?? [], 'is_array')
            );

            if ($results !== []) {
                Cache::put($cacheKey.'_stale', $results, now()->addDays(7));
            }

            return $results !== [] ? $results : $this->staleAnimeSearch($cacheKey);
        });
    }

    /** @return array<string, mixed>|null */
    public function anime(int $malId): ?array
    {
        return Cache::remember("jikan_anime_{$malId}", 3600, function () use ($malId) {
            $response = $this->http()->get("{$this->base}/anime/{$malId}/full");

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json('data');
            if (! is_array($data)) {
                return null;
            }

            $mapped = $this->mapAnime($data);
            $mapped['synopsis'] = strip_tags((string) ($data['synopsis'] ?? $mapped['synopsis'] ?? ''));
            $mapped['trailer'] = $this->trailerEmbed($data);
            $mapped['episodes_list'] = $this->buildEpisodeList((int) ($data['episodes'] ?? 0));
            $mapped['studios'] = collect($data['studios'] ?? [])->pluck('name')->filter()->values()->all();
            $mapped['genres'] = collect($data['genres'] ?? [])
                ->merge($data['themes'] ?? [])
                ->merge($data['demographics'] ?? [])
                ->pluck('name')
                ->filter()
                ->values()
                ->all();

            return $mapped;
        });
    }

    /** @param  array<string, mixed>  $data */
    protected function mapAnime(array $data): array
    {
        $malId = (int) ($data['mal_id'] ?? 0);
        $images = $data['images'] ?? [];
        $jpg = is_array($images) ? ($images['jpg'] ?? []) : [];
        $cover = is_array($jpg) ? ($jpg['large_image_url'] ?? $jpg['image_url'] ?? null) : null;

        return [
            'mal_id' => $malId,
            'title' => (string) ($data['title'] ?? 'Unknown'),
            'title_english' => $data['title_english'] ?? null,
            'synopsis' => strip_tags((string) ($data['synopsis'] ?? '')),
            'episodes' => $data['episodes'] ?? '?',
            'score' => $data['score'] ?? null,
            'rating' => $data['rating'] ?? null,
            'status' => $data['status'] ?? 'Unknown',
            'year' => $data['year'] ?? ($data['aired']['prop']['year'] ?? null),
            'cover_url' => $cover,
            'genres' => collect($data['genres'] ?? [])->pluck('name')->filter()->values()->all(),
            'url' => route('anime.show', $malId),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function trailerEmbed(array $data): ?string
    {
        $trailer = $data['trailer'] ?? null;
        if (! is_array($trailer)) {
            return null;
        }

        $youtube = $trailer['youtube_id'] ?? null;
        if (is_string($youtube) && $youtube !== '') {
            return "https://www.youtube.com/embed/{$youtube}";
        }

        $url = $trailer['url'] ?? null;
        if (is_string($url) && str_contains($url, 'youtube.com/watch')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $params);

            if (! empty($params['v'])) {
                return 'https://www.youtube.com/embed/'.$params['v'];
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    protected function buildEpisodeList(int $count): array
    {
        $count = min(max($count, 0), 24);
        if ($count === 0) {
            return [
                ['number' => 1, 'title' => 'Episode 1'],
                ['number' => 2, 'title' => 'Episode 2'],
                ['number' => 3, 'title' => 'Episode 3'],
            ];
        }

        $out = [];
        for ($i = 1; $i <= $count; $i++) {
            $out[] = ['number' => $i, 'title' => "Episode {$i}"];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    protected function staleAnimeSearch(string $cacheKey): array
    {
        $stale = Cache::get($cacheKey.'_stale');

        return is_array($stale) ? $stale : [];
    }

    protected function http()
    {
        $verify = app()->environment('local')
            ? false
            : (is_file($cacert = base_path('cacert.pem')) ? $cacert : true);

        return Http::connectTimeout($this->connectTimeout)
            ->timeout($this->timeout)
            ->withOptions(['verify' => $verify])
            ->withHeaders(['Accept' => 'application/json'])
            ->retry(1, 200, throw: false);
    }
}
