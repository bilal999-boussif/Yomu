<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ConsumetMangaService
{
    protected string $base;

    protected int $timeout;

    public function __construct()
    {
        $this->base = rtrim((string) config('yomu.consumet_url', 'https://api.consumet.org'), '/');
        $this->timeout = (int) config('yomu.consumet_timeout', 5);
    }

    /**
     * Search manga via Consumet → MangaDex provider (fallback).
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query, int $limit = 24): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'consumet_md_search_'.md5(strtolower($query)).'_'.$limit;

        return Cache::remember($cacheKey, (int) config('yomu.search_cache_ttl', 3600), function () use ($query, $limit) {
            try {
                $response = $this->http()->get("{$this->base}/manga/mangadex/".rawurlencode($query));

                if (! $response->successful()) {
                    Log::debug('Consumet manga search failed', ['status' => $response->status(), 'query' => $query]);

                    return [];
                }

                $results = $response->json('results') ?? $response->json('data') ?? [];
                if (! is_array($results)) {
                    return [];
                }

                $out = [];
                foreach (array_slice($results, 0, $limit) as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $mapped = $this->mapRow($row);
                    if ($mapped !== null) {
                        $out[] = $mapped;
                    }
                }

                return $out;
            } catch (\Throwable $e) {
                Log::debug('Consumet manga search exception', ['query' => $query, 'error' => $e->getMessage()]);

                return [];
            }
        });
    }

    /** @return list<string> */
    public function chapterPages(string $mangaDexChapterId): array
    {
        return Cache::remember("consumet_md_pages_{$mangaDexChapterId}", 1800, function () use ($mangaDexChapterId) {
            try {
                $response = $this->http()->get("{$this->base}/manga/mangadex/read/{$mangaDexChapterId}");
                if (! $response->successful()) {
                    return [];
                }

                $images = $response->json('images') ?? $response->json('pages') ?? [];
                if (! is_array($images)) {
                    return [];
                }

                $out = [];
                foreach ($images as $img) {
                    if (is_string($img) && $img !== '') {
                        $out[] = $img;
                    } elseif (is_array($img) && is_string($img['url'] ?? null)) {
                        $out[] = $img['url'];
                    }
                }

                return $out;
            } catch (\Throwable $e) {
                Log::debug('Consumet manga read failed', ['error' => $e->getMessage()]);

                return [];
            }
        });
    }

    /** @param  array<string, mixed>  $row */
    protected function mapRow(array $row): ?array
    {
        $id = (string) ($row['id'] ?? '');
        if ($id === '') {
            return null;
        }

        $title = (string) ($row['title'] ?? $row['name'] ?? 'Untitled');
        $cover = (string) ($row['image'] ?? $row['thumbnail'] ?? $row['cover'] ?? '');
        if ($cover === '' && ! empty($row['image']['url'])) {
            $cover = (string) $row['image']['url'];
        }

        return [
            'id' => $id,
            'title' => $title,
            'author' => (string) ($row['author'] ?? $row['authors'][0] ?? 'Unknown author'),
            'cover_url' => $cover !== '' ? $cover : $this->placeholder($title),
            'cover_url_thumb' => $cover,
            'url' => route('manga.show', $id),
        ];
    }

    protected function placeholder(string $title): string
    {
        return 'https://ui-avatars.com/api/?name='.urlencode($title).'&background=1e1b4b&color=a78bfa&size=512';
    }

    protected function http()
    {
        $verify = app()->environment('local') ? false : (is_file($cacert = base_path('cacert.pem')) ? $cacert : true);

        return Http::connectTimeout(4)
            ->timeout($this->timeout)
            ->withOptions(['verify' => $verify])
            ->withHeaders(['Accept' => 'application/json'])
            ->retry(1, 200, throw: false);
    }
}
