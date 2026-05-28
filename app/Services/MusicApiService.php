<?php

namespace App\Services;

use App\Support\MaghrebMusicFilter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * BhaskarPanja93 MusicAPI — prepare / fetch / audio streaming.
 *
 * @see https://github.com/BhaskarPanja93/MusicAPI
 */
class MusicApiService
{
    public const ID_PREFIX = 'ma|';

    protected string $baseUrl;

    protected int $timeout;

    protected int $cacheTtl;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('music.musicapi.base_url', 'https://bhindi1.ddns.net/music/api'), '/');
        $this->timeout = (int) config('music.musicapi.timeout', 8);
        $this->cacheTtl = (int) config('music.musicapi.cache_ttl', 86400);
    }

    public function isEnabled(): bool
    {
        return (bool) config('music.musicapi.enabled', true);
    }

    public function makeId(string $apiSongId): string
    {
        return self::ID_PREFIX.$apiSongId;
    }

    public function parseId(string $id): ?string
    {
        if (! str_starts_with($id, self::ID_PREFIX)) {
            return null;
        }

        $raw = substr($id, strlen(self::ID_PREFIX));

        return $raw !== '' ? $raw : null;
    }

    /** @return array<string, mixed>|null */
    public function prepare(string $songName): ?array
    {
        $songName = trim($songName);
        if ($songName === '' || ! $this->isEnabled()) {
            return null;
        }

        $cacheKey = 'musicapi.prepare.'.md5(mb_strtolower($songName));

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($songName) {
            $response = $this->http()->get($this->baseUrl.'/prepare/'.rawurlencode($songName));

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            if (! is_array($data)) {
                return null;
            }

            $id = $data['id'] ?? $data['song_id'] ?? null;
            if (! is_string($id) || $id === '') {
                return null;
            }

            return $data;
        });
    }

    /** @return array<string, mixed>|null */
    public function fetch(string $apiSongId): ?array
    {
        if ($apiSongId === '' || ! $this->isEnabled()) {
            return null;
        }

        $cacheKey = 'musicapi.fetch.'.$apiSongId;

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($apiSongId) {
            $response = $this->http()->get($this->baseUrl.'/fetch/'.rawurlencode($apiSongId));

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();

            return is_array($data) ? $data : null;
        });
    }

    public function audioUrl(string $apiSongId): ?string
    {
        if ($apiSongId === '' || ! $this->isEnabled()) {
            return null;
        }

        $cacheKey = 'musicapi.audio.'.$apiSongId;

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($apiSongId) {
            $response = $this->http()->get($this->baseUrl.'/audio/'.rawurlencode($apiSongId));

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            if (! is_array($data)) {
                return null;
            }

            $url = $data['url'] ?? $data['audio_url'] ?? $data['stream_url'] ?? null;

            return is_string($url) && str_starts_with($url, 'http') ? $url : null;
        });
    }

    /**
     * Resolve a search/prepare query to a BMusic song array.
     *
     * @return array<string, mixed>|null
     */
    public function resolveQuery(string $query): ?array
    {
        $query = trim($query);
        if ($query === '') {
            return null;
        }

        $cacheKey = 'musicapi.song.query.'.md5(mb_strtolower($query));

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($query) {
            $prepared = $this->prepare($query);
            if (! $prepared) {
                return null;
            }

            $apiId = (string) ($prepared['id'] ?? $prepared['song_id'] ?? '');
            if ($apiId === '') {
                return null;
            }

            return $this->songFromApiId($apiId, $this->fetch($apiId) ?? $prepared);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchSongs(string $query, int $limit = 24): array
    {
        $query = trim($query);
        if ($query === '' || ! $this->isEnabled()) {
            return [];
        }

        $cacheKey = 'musicapi.search.'.md5(mb_strtolower($query)).'.'.$limit;

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($query, $limit) {
            /** @var MaghrebMusicFilter $filter */
            $filter = app(MaghrebMusicFilter::class);
            $songs = [];
            $seen = [];

            foreach ($this->searchQueriesFor($query) as $variant) {
                if (count($songs) >= $limit) {
                    break;
                }
                $song = $this->resolveQuery($variant);
                if (! $song || ! $filter->passes($song)) {
                    continue;
                }
                $key = (string) ($song['id'] ?? '');
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $songs[] = $song;
            }

            return $songs;
        });
    }

    /** @return list<string> */
    protected function searchQueriesFor(string $query): array
    {
        $variants = [$query, $query.' official', $query.' official audio'];
        $q = mb_strtolower($query, 'UTF-8');

        foreach (config('morocco_catalog.tracks', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $artist = (string) ($row['artist'] ?? '');
            $title = (string) ($row['title'] ?? '');
            $blob = mb_strtolower($artist.' '.$title, 'UTF-8');
            if ($artist !== '' && (str_contains($blob, $q) || str_contains($q, mb_strtolower($artist, 'UTF-8')))) {
                $variants[] = trim($artist.' '.$title);
            }
        }

        foreach (config('moroccan_artists', []) as $alias => $profile) {
            if (! is_array($profile)) {
                continue;
            }
            $canonical = (string) ($profile['canonical'] ?? '');
            $aliasL = mb_strtolower((string) $alias, 'UTF-8');
            if ($canonical !== '' && ($q === $aliasL || str_contains($aliasL, $q) || str_contains($q, $aliasL))) {
                $variants[] = $canonical;
                foreach (array_slice((array) ($profile['queries'] ?? []), 0, 3) as $extra) {
                    $variants[] = (string) $extra;
                }
            }
        }

        return array_values(array_unique(array_filter(array_map('trim', $variants))));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function homeTracks(int $limit = 12): array
    {
        $cacheKey = 'musicapi.home.'.$limit;

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($limit) {
            $queries = ['top songs 2025', 'global hits'];
            foreach (config('morocco_catalog.tracks', []) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $queries[] = trim(($row['artist'] ?? '').' '.($row['title'] ?? ''));
            }

            $songs = [];
            foreach ($queries as $q) {
                foreach ($this->searchSongs($q, 3) as $song) {
                    $songs[] = $song;
                    if (count($songs) >= $limit) {
                        return array_slice($songs, 0, $limit);
                    }
                }
            }

            return array_slice($songs, 0, $limit);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function moroccoFeatured(int $limit = 8): array
    {
        $cacheKey = 'musicapi.morocco.'.$limit;

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($limit) {
            $songs = [];
            $seen = [];

            foreach (config('morocco_catalog.tracks', []) as $row) {
                if (! is_array($row) || count($songs) >= $limit) {
                    break;
                }
                $q = trim(($row['artist'] ?? '').' '.($row['title'] ?? ''));
                $song = $this->resolveQuery($q);
                if (! $song) {
                    continue;
                }
                $id = (string) ($song['id'] ?? '');
                if ($id === '' || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                $songs[] = $song;
            }

            return $songs;
        });
    }

    /**
     * @param  array<string, mixed>|null  $meta
     * @return array<string, mixed>|null
     */
    public function songFromApiId(string $apiSongId, ?array $meta = null): ?array
    {
        $meta ??= $this->fetch($apiSongId);
        $audio = $this->audioUrl($apiSongId);

        $title = (string) ($meta['title'] ?? $meta['name'] ?? 'Unknown');
        $artist = (string) ($meta['artist'] ?? $meta['artist_name'] ?? $meta['uploader'] ?? 'Unknown');
        $image = (string) ($meta['thumbnail'] ?? $meta['image_url'] ?? $meta['cover'] ?? '');
        $duration = (int) ($meta['duration'] ?? $meta['duration_seconds'] ?? 0);

        $song = [
            'id' => $this->makeId($apiSongId),
            'title' => $title,
            'artist' => $artist,
            'album' => (string) ($meta['album'] ?? 'BMusic'),
            'image_url' => $image !== '' ? $image : $this->placeholder($title, $artist),
            'duration' => $duration,
            'duration_formatted' => $this->formatDuration($duration),
            'source' => 'musicapi',
            'musicapi_id' => $apiSongId,
        ];

        if ($audio) {
            $song['audio_url'] = $audio;
            $song['stream_url'] = $audio;
            $song['media_url'] = $audio;
        }

        return $song;
    }

    /**
     * @param  array<string, mixed>  $song
     * @return array<string, mixed>
     */
    public function playbackInfo(array $song): array
    {
        $id = (string) ($song['id'] ?? '');
        $apiId = $this->parseId($id) ?? (string) ($song['musicapi_id'] ?? '');

        if ($apiId === '') {
            $query = trim(($song['artist'] ?? '').' '.($song['title'] ?? ''));
            $resolved = $this->resolveQuery($query);
            if ($resolved) {
                $song = array_merge($song, $resolved);
                $apiId = $this->parseId((string) ($resolved['id'] ?? '')) ?? '';
            }
        }

        if ($apiId !== '') {
            $url = $song['audio_url'] ?? $this->audioUrl($apiId);
            $full = $this->songFromApiId($apiId) ?? $song;

            if ($url) {
                return [
                    'mode' => 'direct',
                    'audio_url' => $url,
                    'song' => array_merge($full, ['audio_url' => $url]),
                ];
            }
        }

        return [
            'mode' => 'audio',
            'audio_url' => route('music.play', ['id' => urlencode($id ?: 'unknown')]),
            'song' => $song,
        ];
    }

    public function prefetch(string $id, ?string $title = null, ?string $artist = null): void
    {
        $apiId = $this->parseId($id);
        if ($apiId) {
            $this->audioUrl($apiId);

            return;
        }

        if ($title || $artist) {
            $this->resolveQuery(trim("{$artist} {$title}"));
        }
    }

    protected function placeholder(string $title, string $artist): string
    {
        $label = urlencode(trim("{$title} {$artist}"));

        return "https://ui-avatars.com/api/?name={$label}&background=181818&color=B50938&size=512&bold=true";
    }

    protected function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '—';
        }
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;

        return sprintf('%d:%02d', $m, $s);
    }

    protected function http()
    {
        return Http::connectTimeout(3)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withHeaders([
                'User-Agent' => 'BMusic/1.0 Laravel',
                'Accept' => 'application/json',
            ]);
    }
}
