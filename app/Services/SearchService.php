<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SearchService
{
    public function __construct(
        protected MangaDexService $mangaDex,
        protected JikanService $jikan,
        protected ConsumetMangaService $consumetManga,
        protected ConsumetService $consumet,
        protected AnalyticsService $analytics,
    ) {}

    /**
     * Cached search payload for API / page (1 hour by default).
     *
     * @return array{q: string, type: string, count: int, items: list<array<string, mixed>>, error: string|null, source: string|null}
     */
    public function search(string $query, string $type): array
    {
        $query = trim($query);
        $type = $type === 'anime' ? 'anime' : 'manga';

        if ($query === '' || mb_strlen($query) < 2) {
            return [
                'q' => $query,
                'type' => $type,
                'count' => 0,
                'items' => [],
                'error' => null,
                'source' => null,
            ];
        }

        $cacheKey = 'search_'.md5(mb_strtolower($query)).'_'.$type;
        $ttl = (int) config('yomu.search_cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, fn () => $type === 'anime'
            ? $this->searchAnime($query)
            : $this->searchManga($query));
    }

    /** Warm popular searches into cache. */
    public function prefetchPopular(): int
    {
        $warmed = 0;

        foreach (config('yomu.popular_searches', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $q = trim((string) ($row['q'] ?? ''));
            $type = ($row['type'] ?? 'manga') === 'anime' ? 'anime' : 'manga';
            if ($q === '') {
                continue;
            }
            $this->search($q, $type);
            $warmed++;
        }

        return $warmed;
    }

    /**
     * @return array{q: string, type: string, count: int, items: list<array<string, mixed>>, error: string|null, source: string|null}
     */
    protected function searchManga(string $q): array
    {
        $blockedManga = $this->analytics->blockedMangaIds();
        $items = [];
        $source = null;
        $apiError = false;

        try {
            $items = $this->mangaDex->search($q, 24);
            if ($items !== []) {
                $source = 'mangadex';
            }
        } catch (\Throwable $e) {
            $apiError = true;
            Log::warning('MangaDex search failed', ['query' => $q, 'error' => $e->getMessage()]);
        }

        if ($items === []) {
            try {
                $items = $this->consumetManga->search($q, 24);
                if ($items !== []) {
                    $source = 'consumet';
                    $apiError = false;
                }
            } catch (\Throwable $e) {
                $apiError = true;
                Log::warning('Consumet manga search failed', ['query' => $q, 'error' => $e->getMessage()]);
            }
        }

        $items = array_values(array_filter(
            $items,
            fn ($item) => ! in_array($item['id'] ?? '', $blockedManga, true)
        ));

        $error = null;
        if ($items === []) {
            $error = $apiError
                ? 'Search is temporarily unavailable. Please try again in a moment.'
                : 'No manga found. Try another title or spelling.';
        }

        return [
            'q' => $q,
            'type' => 'manga',
            'count' => count($items),
            'items' => $items,
            'error' => $error,
            'source' => $source,
        ];
    }

    /**
     * @return array{q: string, type: string, count: int, items: list<array<string, mixed>>, error: string|null, source: string|null}
     */
    protected function searchAnime(string $q): array
    {
        $blockedAnime = $this->analytics->blockedAnimeIds();
        $items = [];
        $source = null;
        $apiError = false;

        try {
            $items = $this->jikan->search($q, 24);
            if ($items !== []) {
                $source = 'jikan';
            }
        } catch (\Throwable $e) {
            $apiError = true;
            Log::warning('Jikan search failed', ['query' => $q, 'error' => $e->getMessage()]);
        }

        if ($items === []) {
            try {
                $items = $this->consumet->searchAnimeList($q, 24);
                if ($items !== []) {
                    $source = 'consumet';
                    $apiError = false;
                }
            } catch (\Throwable $e) {
                $apiError = true;
                Log::warning('Consumet anime search failed', ['query' => $q, 'error' => $e->getMessage()]);
            }
        }

        $items = array_values(array_filter(
            $items,
            fn ($item) => ! in_array((int) ($item['mal_id'] ?? 0), $blockedAnime, true)
        ));

        $error = null;
        if ($items === []) {
            $error = $apiError
                ? 'Search is temporarily unavailable. Please try again in a moment.'
                : 'No anime found. Try another title or spelling.';
        }

        return [
            'q' => $q,
            'type' => 'anime',
            'count' => count($items),
            'items' => $items,
            'error' => $error,
            'source' => $source,
        ];
    }
}
