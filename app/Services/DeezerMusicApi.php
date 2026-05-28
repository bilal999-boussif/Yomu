<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Deezer public API — free, no API key, fast metadata + 30s previews.
 * Full-length playback is handled via linked YouTube IDs in MusicService.
 */
class DeezerMusicApi
{
    protected string $base = 'https://api.deezer.com';

    protected int $timeout;

    protected int $connectTimeout;

    public function __construct()
    {
        $this->timeout = (int) config('music.search_timeout', config('music.timeout', 8));
        $this->connectTimeout = (int) config('music.connect_timeout', 3);
    }

    /** @return list<array<string, mixed>> */
    public function searchTracks(string $query, int $limit = 25, int $index = 0): array
    {
        return $this->searchEndpoint('track', $query, $limit, $index, fn ($row) => $this->normalizeTrack($row));
    }

    /** @return list<array<string, mixed>> */
    public function searchArtists(string $query, int $limit = 25, int $index = 0): array
    {
        return $this->searchEndpoint('artist', $query, $limit, $index, fn ($row) => $this->normalizeArtist($row));
    }

    /** @return list<array<string, mixed>> */
    public function searchAlbums(string $query, int $limit = 25, int $index = 0): array
    {
        return $this->searchEndpoint('album', $query, $limit, $index, fn ($row) => $this->normalizeAlbum($row));
    }

    /**
     * @param  callable(array<string, mixed>): (?array<string, mixed>)  $normalizer
     * @return list<array<string, mixed>>
     */
    protected function searchEndpoint(string $type, string $query, int $limit, int $index, callable $normalizer): array
    {
        $query = trim($query);
        if ($query === '' || mb_strlen($query) < 1) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        $index = max(0, $index);
        $cacheKey = 'deezer_'.$type.'_'.md5(strtolower($query)).'_'.$limit.'_'.$index;

        return Cache::remember($cacheKey, 3600, function () use ($type, $query, $limit, $index, $normalizer) {
            try {
                $response = $this->http()->get("{$this->base}/search/{$type}", [
                    'q' => $query,
                    'limit' => $limit,
                    'index' => $index,
                ]);

                if (! $response->successful()) {
                    return [];
                }

                $out = [];
                foreach ($response->json('data') ?? [] as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $normalized = $normalizer($row);
                    if ($normalized !== null) {
                        $out[] = $normalized;
                    }
                }

                return $out;
            } catch (\Throwable $e) {
                Log::debug("Deezer {$type} search failed", ['query' => $query, 'error' => $e->getMessage()]);

                return [];
            }
        });
    }

    /** @return array<string, mixed>|null */
    public function track(string $trackId): ?array
    {
        $trackId = preg_replace('/\D/', '', $trackId) ?? '';
        if ($trackId === '') {
            return null;
        }

        $cacheKey = 'deezer_track_'.$trackId;

        return Cache::remember($cacheKey, 86400, function () use ($trackId) {
            try {
                $response = $this->http()->get("{$this->base}/track/{$trackId}");
                if (! $response->successful()) {
                    return null;
                }

                return $this->normalizeTrack($response->json() ?? []);
            } catch (\Throwable $e) {
                Log::debug('Deezer track failed', ['id' => $trackId]);

                return null;
            }
        });
    }

    public function previewUrl(string $trackId): ?string
    {
        $track = $this->track($trackId);

        $url = $track['preview_url'] ?? null;

        return is_string($url) && str_starts_with($url, 'http') ? $url : null;
    }

    /** @param  array<string, mixed>  $track */
    public function normalizeTrack(array $track): ?array
    {
        $id = $track['id'] ?? null;
        $title = trim((string) ($track['title'] ?? ''));
        if (! $id || $title === '') {
            return null;
        }

        $artist = (string) ($track['artist']['name'] ?? $track['artist_name'] ?? 'Unknown');
        $cover = (string) (
            $track['album']['cover_xl']
            ?? $track['album']['cover_big']
            ?? $track['album']['cover_medium']
            ?? ''
        );

        $preview = (string) ($track['preview'] ?? '');

        return [
            'id' => 'dz|'.$id,
            'title' => $title,
            'artist' => $artist,
            'album' => (string) ($track['album']['title'] ?? ''),
            'duration' => (int) ($track['duration'] ?? 0),
            'duration_formatted' => $this->formatDuration((int) ($track['duration'] ?? 0)),
            'image_url' => $cover !== '' ? $cover : null,
            'preview_url' => $preview !== '' ? $preview : null,
            'source' => 'dz',
            'deezer_id' => (string) $id,
        ];
    }

    /** @param  array<string, mixed>  $artist */
    public function normalizeArtist(array $artist): ?array
    {
        $id = $artist['id'] ?? null;
        $name = trim((string) ($artist['name'] ?? ''));
        if (! $id || $name === '') {
            return null;
        }

        $picture = (string) (
            $artist['picture_xl']
            ?? $artist['picture_big']
            ?? $artist['picture_medium']
            ?? ''
        );

        return [
            'id' => 'dzar|'.$id,
            'name' => $name,
            'image_url' => $picture !== '' ? $picture : null,
            'deezer_artist_id' => (string) $id,
        ];
    }

    /** @param  array<string, mixed>  $album */
    public function normalizeAlbum(array $album): ?array
    {
        $id = $album['id'] ?? null;
        $title = trim((string) ($album['title'] ?? ''));
        if (! $id || $title === '') {
            return null;
        }

        $artist = (string) ($album['artist']['name'] ?? 'Various');
        $cover = (string) (
            $album['cover_xl']
            ?? $album['cover_big']
            ?? $album['cover_medium']
            ?? ''
        );

        return [
            'id' => 'dzal|'.$id,
            'name' => $title,
            'artist' => $artist,
            'image_url' => $cover !== '' ? $cover : null,
        ];
    }

    protected function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0:00';
        }
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;

        return sprintf('%d:%02d', $m, $s);
    }

    protected function http()
    {
        return Http::withoutVerifying()
            ->connectTimeout($this->connectTimeout)
            ->timeout($this->timeout)
            ->withHeaders([
                'User-Agent' => 'BMusic/1.0',
                'Accept' => 'application/json',
            ]);
    }
}
