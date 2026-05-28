<?php

namespace App\Services;

use App\Support\MaghrebMusicFilter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MusicService
{
    protected DeezerMusicApi $deezer;
    protected int $timeout;

    /** @var list<string> */
    protected array $audiusHosts;

    /** @var list<string> */
    protected array $pipedHosts;

    /** @var list<string> */
    protected array $saavnHosts;

    /** @var list<string> */
    protected array $invidiousHosts;

    protected int $cacheSearchTtl;

    protected int $cacheSongTtl;

    protected int $cacheStreamTtl;

    protected int $connectTimeout;

    public function __construct(DeezerMusicApi $deezer)
    {
        $this->deezer = $deezer;
        $this->timeout = (int) config('music.timeout', 12);
        $this->connectTimeout = (int) config('music.connect_timeout', 5);
        $this->cacheSearchTtl = (int) config('music.cache_search', 86400);
        $this->cacheSongTtl = (int) config('music.cache_song', 86400);
        $this->cacheStreamTtl = (int) config('music.cache_stream', 1800);
        $this->audiusHosts = config('music.audius_hosts', []);
        $this->pipedHosts = config('music.piped_hosts', []);
        $this->saavnHosts = config('music.saavn_hosts', []);
        $this->invidiousHosts = config('music.invidious_hosts', []);
    }

    public function playerUrl(string $id): string
    {
        return route('music.play', ['id' => $id]);
    }

    public function searchSongs(string $query, int $limit = 10, bool $fast = false): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'songs.'.($fast ? 'fast.' : '').md5(strtolower($query)).'.'.$limit;

        return Cache::remember($cacheKey, $this->cacheSearchTtl, function () use ($query, $limit, $fast) {
            $catalog = $this->searchCatalog($query, $limit);

            if ($fast) {
                $need = max(0, $limit - count($catalog));
                $remote = [];

                foreach (array_slice($this->searchQueryVariants($query), 0, 3) as $variant) {
                    if (count($remote) >= $need) {
                        break;
                    }
                    $batch = min(25, $need - count($remote));
                    $remote = $this->mergeUnique(
                        $remote,
                        $this->collectFromAllSources($variant, $batch, true)
                    );
                }

                if (count($remote) < $need) {
                    foreach (range(0, 175, 25) as $index) {
                        if (count($remote) >= $need) {
                            break;
                        }
                        $batch = min(25, $need - count($remote));
                        /** @var MaghrebMusicFilter $filter */
                        $filter = app(MaghrebMusicFilter::class);
                        $extra = array_values(array_filter(
                            $this->deezer->searchTracks($query, $batch, $index),
                            fn ($s) => is_array($s) && $filter->passes($s)
                        ));
                        $remote = $this->mergeUnique($remote, $extra);
                        if (count($extra) < $batch) {
                            break;
                        }
                    }
                }

                return array_slice($this->mergeUnique($catalog, $remote), 0, $limit);
            }

            $songs = $this->mergeUnique($catalog, $this->performSearch($query, max(0, $limit - count($catalog))));

            return array_map(fn ($s) => $this->enrichSongWithYoutube(is_array($s) ? $s : []), $songs);
        });
    }

    /**
     * Full search index: songs, artists (Deezer artist API + catalog), albums.
     *
     * @return array{songs: list<array<string, mixed>>, artists: list<array<string, mixed>>, albums: list<array<string, mixed>>, knownArtist: array<string, mixed>|null}
     */
    public function buildSearchIndex(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['songs' => [], 'artists' => [], 'albums' => [], 'knownArtist' => null];
        }

        $cacheKey = 'search.index.v2.'.md5(strtolower($query));

        return Cache::remember($cacheKey, $this->cacheSearchTtl, function () use ($query) {
            /** @var MaghrebMusicFilter $filter */
            $filter = app(MaghrebMusicFilter::class);

            $maxSongs = (int) config('music.search_max_songs', 100);
            $maxArtists = (int) config('music.search_max_artists', 60);
            $maxAlbums = (int) config('music.search_max_albums', 40);

            $knownArtist = $this->matchKnownArtist($query);

            /** @var MusicApiService $musicApi */
            $musicApi = app(MusicApiService::class);
            $apiSongs = $musicApi->isEnabled() ? $musicApi->searchSongs($query, min(30, $maxSongs)) : [];

            $legacySongs = array_values(array_filter(
                $this->searchSongs($query, $maxSongs, fast: true),
                fn ($s) => is_array($s) && $filter->passes($s)
            ));

            $songs = $this->mergeUnique($apiSongs, $legacySongs);
            $songs = array_values(array_filter($songs, fn ($s) => is_array($s) && $filter->passes($s)));
            $songs = array_slice($songs, 0, $maxSongs);

            $artists = $this->searchArtists($query, $maxArtists, $knownArtist, $filter);
            $artists = $this->mergeArtistsFromSongs($artists, $songs, $knownArtist);

            $albums = $this->searchAlbumsForQuery($query, $maxAlbums, $songs, $filter);

            return [
                'songs' => $songs,
                'artists' => array_slice($artists, 0, $maxArtists),
                'albums' => $albums,
                'knownArtist' => $knownArtist,
            ];
        });
    }

    /**
     * @param  list<array<string, mixed>>  $artists
     * @param  list<array<string, mixed>>  $songs
     * @param  array<string, mixed>|null  $knownArtist
     * @return list<array<string, mixed>>
     */
    protected function mergeArtistsFromSongs(array $artists, array $songs, ?array $knownArtist): array
    {
        $map = [];
        foreach ($artists as $artist) {
            $name = trim((string) ($artist['name'] ?? ''));
            if ($name !== '') {
                $map[mb_strtolower($name, 'UTF-8')] = $artist;
            }
        }

        foreach ($songs as $song) {
            $name = trim((string) ($song['artist'] ?? ''));
            if ($name === '' || $name === 'Unknown') {
                continue;
            }
            $key = mb_strtolower($name, 'UTF-8');
            if (! isset($map[$key])) {
                $map[$key] = [
                    'name' => $name,
                    'image_url' => $this->imageUrlForSong($song),
                    'song_count' => 0,
                    'verified' => false,
                ];
            }
            $map[$key]['song_count'] = (int) ($map[$key]['song_count'] ?? 0) + 1;
            if (empty($map[$key]['image_url'])) {
                $map[$key]['image_url'] = $this->imageUrlForSong($song);
            }
        }

        $list = array_values($map);
        usort($list, function ($a, $b) {
            if (($a['verified'] ?? false) !== ($b['verified'] ?? false)) {
                return ($b['verified'] ?? false) <=> ($a['verified'] ?? false);
            }

            return ($b['song_count'] ?? 0) <=> ($a['song_count'] ?? 0);
        });

        return $list;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchArtists(string $query, int $limit = 50, ?array $knownArtist = null, ?MaghrebMusicFilter $filter = null): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $filter ??= app(MaghrebMusicFilter::class);
        $map = [];

        if ($knownArtist) {
            $canonical = (string) $knownArtist['canonical'];
            $map[mb_strtolower($canonical)] = [
                'name' => $canonical,
                'image_url' => $knownArtist['image_url'] ?? null,
                'song_count' => 0,
                'verified' => true,
            ];
        }

        for ($index = 0; count($map) < $limit && $index < 200; $index += 25) {
            $batch = $this->deezer->searchArtists($query, 25, $index);
            if ($batch === []) {
                break;
            }
            foreach ($batch as $artist) {
                $name = trim((string) ($artist['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                if (! $filter->passes(['title' => '', 'artist' => $name, 'album' => ''])) {
                    continue;
                }
                $key = mb_strtolower($name, 'UTF-8');
                if (! isset($map[$key])) {
                    $map[$key] = [
                        'name' => $name,
                        'image_url' => $artist['image_url'] ?? null,
                        'song_count' => 0,
                        'verified' => false,
                    ];
                }
            }
            if (count($batch) < 25) {
                break;
            }
        }

        return array_slice(array_values($map), 0, $limit);
    }

    /**
     * @param  list<array<string, mixed>>  $songs
     * @return list<array<string, mixed>>
     */
    protected function searchAlbumsForQuery(string $query, int $limit, array $songs, MaghrebMusicFilter $filter): array
    {
        $map = [];

        for ($index = 0; count($map) < $limit && $index < 125; $index += 25) {
            $batch = $this->deezer->searchAlbums($query, 25, $index);
            if ($batch === []) {
                break;
            }
            foreach ($batch as $album) {
                $name = trim((string) ($album['name'] ?? ''));
                $artist = trim((string) ($album['artist'] ?? 'Various'));
                if ($name === '') {
                    continue;
                }
                if (! $filter->passes(['title' => $name, 'artist' => $artist, 'album' => ''])) {
                    continue;
                }
                $key = mb_strtolower($name.'|'.$artist, 'UTF-8');
                if (! isset($map[$key])) {
                    $map[$key] = [
                        'name' => $name,
                        'artist' => $artist,
                        'image_url' => $album['image_url'] ?? null,
                        'song_count' => 0,
                    ];
                }
            }
            if (count($batch) < 25) {
                break;
            }
        }

        foreach ($songs as $song) {
            if (count($map) >= $limit) {
                break;
            }
            $name = trim($song['album'] ?? '');
            if ($name === '' || $name === 'BMusic') {
                $name = "{$query} — ".($song['artist'] ?? 'Various');
            }
            $artist = trim($song['artist'] ?? 'Various');
            $key = mb_strtolower($name.'|'.$artist, 'UTF-8');
            if (! isset($map[$key])) {
                $map[$key] = [
                    'name' => $name,
                    'artist' => $artist,
                    'image_url' => $this->imageUrlForSong($song),
                    'song_count' => 0,
                ];
            }
            $map[$key]['song_count']++;
        }

        return array_slice(array_values($map), 0, $limit);
    }

    /** @param  array<string, mixed>  $song */
    public function enrichSongWithYoutube(array $song): array
    {
        if (! empty($song['youtube_id'])) {
            return $song;
        }

        $id = (string) ($song['id'] ?? '');
        if (preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
            $song['youtube_id'] = $m[1];

            return $song;
        }

        $yt = $this->resolveYoutubeVideoId(
            (string) ($song['artist'] ?? ''),
            (string) ($song['title'] ?? '')
        );
        if ($yt) {
            $song['youtube_id'] = $yt;
        }

        return $song;
    }

    public function youtubeIdFor(string $id, ?string $title = null, ?string $artist = null): ?string
    {
        $cached = Cache::get('bmusic_youtube_id_'.md5($id));
        if (is_string($cached) && strlen($cached) === 11) {
            return $cached;
        }

        if (preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
            return $m[1];
        }

        $parsed = $this->parseId($id);
        foreach (config('morocco_catalog.tracks', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $yt = trim((string) ($row['youtube_id'] ?? ''));
            if (strlen($yt) !== 11) {
                continue;
            }
            if ($parsed && $parsed['source'] === 'bm' && (string) ($row['key'] ?? '') === $parsed['value']) {
                return $yt;
            }
            if ($parsed && $parsed['source'] === 'dz' && (string) ($row['deezer_id'] ?? '') === $parsed['value']) {
                return $yt;
            }
        }

        if ($parsed && $parsed['source'] === 'dz') {
            $track = $this->deezer->track($parsed['value']);
            if ($track) {
                $title = $title ?: (string) ($track['title'] ?? '');
                $artist = $artist ?: (string) ($track['artist'] ?? '');
            }
        }

        $yt = $this->resolveYoutubeVideoId((string) $artist, (string) $title);
        if ($yt) {
            Cache::put('bmusic_youtube_id_'.md5($id), $yt, 86400);
        }

        return $yt;
    }

    public function resolveYoutubeVideoId(string $artist, string $title): ?string
    {
        $query = trim("{$artist} {$title}");
        if ($query === '' || mb_strlen($query) < 3) {
            return null;
        }

        $cacheKey = 'bmusic_yt_resolve_'.md5(strtolower($query));

        return Cache::remember($cacheKey, 86400, function () use ($artist, $title, $query) {
            $results = $this->searchYoutube($query.' official audio', 3);
            $artistL = mb_strtolower($artist, 'UTF-8');

            foreach ($results as $row) {
                if (! preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', (string) ($row['id'] ?? ''), $m)) {
                    continue;
                }
                $blob = mb_strtolower(($row['title'] ?? '').' '.($row['artist'] ?? ''), 'UTF-8');
                if ($artistL !== '' && ! str_contains($blob, $artistL) && mb_strlen($artistL) > 3) {
                    continue;
                }

                return $m[1];
            }

            if (! empty($results[0]['id']) && preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', (string) $results[0]['id'], $m)) {
                return $m[1];
            }

            return null;
        });
    }

    /**
     * Fast playback resolution — no blocking YouTube search on play.
     *
     * @return array<string, mixed>
     */
    public function playbackInfo(string $id, ?string $title = null, ?string $artist = null): array
    {
        if ($title !== null || $artist !== null) {
            $this->rememberSongMeta($id, [
                'title' => $title ?? '',
                'artist' => $artist ?? '',
            ]);
        }

        /** @var MusicFallbackService $fallback */
        $fallback = app(MusicFallbackService::class);
        $fallbackResult = $fallback->resolvePlayback(
            $title ?? 'Track',
            $artist ?? 'Artist',
            $id
        );
        if (($fallbackResult['mode'] ?? '') === 'direct' && ! empty($fallbackResult['audio_url'])) {
            return $fallbackResult;
        }
        if (($fallbackResult['mode'] ?? '') === 'youtube' && ! empty($fallbackResult['youtube_id'])) {
            return $fallbackResult;
        }

        $parsed = $this->parseId($id);
        $meta = Cache::get($this->metaCacheKey($id)) ?? [];
        $song = [
            'id' => $id,
            'title' => $title ?? ($meta['title'] ?? 'Track'),
            'artist' => $artist ?? ($meta['artist'] ?? 'Artist'),
        ];

        $cached = Cache::get('bmusic_song_detail_'.md5($id));
        if (is_array($cached)) {
            $song = array_merge($song, $cached);
        } elseif ($parsed && $parsed['source'] === 'bm') {
            $catalog = $this->catalogSongById($id);
            if (is_array($catalog)) {
                $song = array_merge($song, $catalog);
            }
        }

        $yt = $this->youtubeIdForFast($id, (string) ($song['title'] ?? ''), (string) ($song['artist'] ?? ''));
        if ($yt) {
            $song['youtube_id'] = $yt;

            return [
                'mode' => 'youtube',
                'youtube_id' => $yt,
                'song' => $song,
            ];
        }

        if ($parsed && $parsed['source'] === 'dz') {
            $preview = $this->deezerPreviewUrl($parsed['value']);
            if ($preview) {
                return [
                    'mode' => 'direct',
                    'audio_url' => $preview,
                    'song' => $song,
                ];
            }
        }

        $catalogDirect = $this->catalogUpstreamUrl($id)
            ?? $this->catalogStreamForMeta((string) ($song['title'] ?? ''), (string) ($song['artist'] ?? ''));
        if (is_string($catalogDirect) && str_starts_with($catalogDirect, 'http')) {
            return [
                'mode' => 'direct',
                'audio_url' => $catalogDirect,
                'song' => $song,
            ];
        }

        $candidates = $this->streamCandidates($id);
        $first = $candidates[0] ?? null;
        if (is_string($first) && str_starts_with($first, 'http') && $this->isLikelyDirectAudioUrl($first)) {
            return [
                'mode' => 'direct',
                'audio_url' => $first,
                'song' => $song,
            ];
        }

        return [
            'mode' => 'audio',
            'audio_url' => $this->playerUrl($id),
            'song' => $song,
        ];
    }

    /** Instant YouTube id from catalog / cache / id — never blocks on search. */
    public function youtubeIdForFast(string $id, ?string $title = null, ?string $artist = null): ?string
    {
        $cached = Cache::get('bmusic_youtube_id_'.md5($id));
        if (is_string($cached) && strlen($cached) === 11) {
            return $cached;
        }

        if (preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
            return $m[1];
        }

        $parsed = $this->parseId($id);
        $catalogYt = $this->catalogYoutubeIdFor($parsed, $id);
        if ($catalogYt) {
            Cache::put('bmusic_youtube_id_'.md5($id), $catalogYt, 86400);

            return $catalogYt;
        }

        return null;
    }

    /** @param  array{source: string, value: string}|null  $parsed */
    public function catalogYoutubeIdFor(?array $parsed, string $fullId): ?string
    {
        foreach (config('morocco_catalog.tracks', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $yt = trim((string) ($row['youtube_id'] ?? ''));
            if (strlen($yt) !== 11) {
                continue;
            }
            if ($parsed && $parsed['source'] === 'bm' && (string) ($row['key'] ?? '') === $parsed['value']) {
                return $yt;
            }
            if ($parsed && $parsed['source'] === 'dz' && (string) ($row['deezer_id'] ?? '') === $parsed['value']) {
                return $yt;
            }
        }

        return null;
    }

    public function deezerPreviewUrl(string $trackId): ?string
    {
        $cacheKey = 'bmusic_dz_preview_'.$trackId;
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && str_starts_with($cached, 'http')) {
            return $cached;
        }

        $url = $this->resolveDeezerStream($trackId);
        if ($url) {
            Cache::put($cacheKey, $url, 3600);
        }

        return $url;
    }

    public function isLikelyDirectAudioUrl(string $url): bool
    {
        $u = strtolower($url);

        return str_contains($u, '.mp3')
            || str_contains($u, 'preview')
            || str_contains($u, 'audius')
            || str_contains($u, 'saavn')
            || str_contains($u, 'jiosaavn')
            || str_contains($u, 'soundhelix')
            || str_contains($u, 'cdn');
    }

    /** @return list<array<string, mixed>> */
    public function moroccoHomeCatalog(int $limit = 8): array
    {
        $limit = max(1, min(12, $limit));
        $tracks = config('morocco_catalog.tracks', []);
        $out = [];

        foreach ($tracks as $row) {
            if (count($out) >= $limit) {
                break;
            }
            if (! is_array($row)) {
                continue;
            }
            $song = $this->catalogRowToSong($row);
            if ($song !== null) {
                $out[] = $song;
            }
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    public function searchCatalog(string $query, int $limit = 10): array
    {
        $needle = mb_strtolower(trim($query), 'UTF-8');
        if ($needle === '' || mb_strlen($needle) < 2) {
            return [];
        }

        $matches = [];
        foreach (config('morocco_catalog.tracks', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $blob = mb_strtolower(implode(' ', [
                (string) ($row['title'] ?? ''),
                (string) ($row['artist'] ?? ''),
                (string) ($row['album'] ?? ''),
                implode(' ', (array) ($row['keywords'] ?? [])),
            ]), 'UTF-8');

            if (! str_contains($blob, $needle) && ! $this->catalogKeywordMatch($needle, $row)) {
                continue;
            }

            $song = $this->catalogRowToSong($row);
            if ($song !== null) {
                $matches[] = $song;
            }
            if (count($matches) >= $limit) {
                break;
            }
        }

        return $matches;
    }

  /**
     * @param  array<string, mixed>  $row
     */
    protected function catalogKeywordMatch(string $needle, array $row): bool
    {
        foreach ((array) ($row['keywords'] ?? []) as $kw) {
            $kw = mb_strtolower(trim((string) $kw), 'UTF-8');
            if ($kw !== '' && (str_contains($needle, $kw) || str_contains($kw, $needle))) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<string, mixed>  $row */
    protected function catalogRowToSong(array $row): ?array
    {
        $key = trim((string) ($row['key'] ?? ''));
        if ($key === '') {
            return null;
        }

        $title = (string) ($row['title'] ?? 'Track');
        $artist = (string) ($row['artist'] ?? 'Artist');
        $duration = (int) ($row['duration'] ?? 0);
        $youtubeId = trim((string) ($row['youtube_id'] ?? ''));
        $deezerId = trim((string) ($row['deezer_id'] ?? ''));
        $dz = null;

        if ($deezerId !== '') {
            $dz = $this->deezer->track($deezerId);
            if ($dz) {
                $title = (string) ($dz['title'] ?? $title);
                $artist = (string) ($dz['artist'] ?? $artist);
                $duration = (int) ($dz['duration'] ?? $duration);
            }
            $id = 'dz|'.$deezerId;
            $source = 'dz';
        } else {
            $id = 'bm|'.$key;
            $source = 'bm';
        }

        $song = [
            'id' => $id,
            'title' => $title,
            'artist' => $artist,
            'album' => (string) ($row['album'] ?? ''),
            'duration' => $duration,
            'duration_formatted' => $this->formatDuration($duration),
            'image_url' => $this->normalizeSongImage($id, $title, $artist, (string) (is_array($dz) ? ($dz['image_url'] ?? '') : '')),
            'stream_url' => $this->playerUrl($id),
            'media_url' => $this->playerUrl($id),
            'source' => $source,
        ];

        if (strlen($youtubeId) === 11) {
            $song['youtube_id'] = $youtubeId;
            Cache::put('bmusic_youtube_id_'.md5($id), $youtubeId, 86400);
        }

        if ($deezerId !== '' && is_array($dz) && ! empty($dz['preview_url'])) {
            Cache::put('bmusic_dz_preview_'.$deezerId, $dz['preview_url'], 3600);
        }

        $this->rememberSongMeta($id, $song);

        return $this->enrichSongWithYoutube($song);
    }

    public function catalogSongById(string $id): ?array
    {
        $parsed = $this->parseId($id);
        if (! $parsed || $parsed['source'] !== 'bm') {
            return null;
        }

        foreach (config('morocco_catalog.tracks', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            if ((string) ($row['key'] ?? '') === $parsed['value']) {
                return $this->catalogRowToSong($row);
            }
        }

        return null;
    }

    public function catalogUpstreamUrl(string $id): ?string
    {
        $parsed = $this->parseId($id);
        if (! $parsed || $parsed['source'] !== 'bm') {
            return null;
        }

        $cached = Cache::get('bmusic_catalog_upstream_'.$parsed['value']);
        if (is_string($cached) && str_starts_with($cached, 'http')) {
            return $cached;
        }

        $song = $this->catalogSongById($id);

        return ($song !== null && is_string($song['_catalog_upstream'] ?? null))
            ? $song['_catalog_upstream']
            : null;
    }

    public function catalogStreamForMeta(?string $title, ?string $artist): ?string
    {
        $blob = mb_strtolower(trim((string) $title.' '.(string) $artist), 'UTF-8');
        if ($blob === '' || mb_strlen($blob) < 2) {
            return null;
        }

        foreach (config('morocco_catalog.tracks', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $titleL = mb_strtolower((string) ($row['title'] ?? ''), 'UTF-8');
            $artistL = mb_strtolower((string) ($row['artist'] ?? ''), 'UTF-8');

            if ($titleL !== '' && str_contains($blob, $titleL) && ($artistL === '' || str_contains($blob, $artistL))) {
                return (string) ($row['stream_url'] ?? '');
            }

            if ($this->catalogKeywordMatch($blob, $row)) {
                return (string) ($row['stream_url'] ?? '');
            }
        }

        return null;
    }

    /** Warm stream + playback cache (call on hover / before play). */
    public function prefetchPlay(string $id, ?string $title = null, ?string $artist = null): void
    {
        if ($title !== null || $artist !== null) {
            $this->rememberSongMeta($id, [
                'title' => $title ?? '',
                'artist' => $artist ?? '',
            ]);
        }

        $cacheKey = 'bmusic_playback_v2_'.md5($id);
        if (! Cache::has($cacheKey)) {
            Cache::put($cacheKey, $this->playbackInfo($id, $title, $artist), 3600);
        }

        $parsed = $this->parseId($id);
        if ($parsed && $parsed['source'] === 'dz') {
            $this->deezerPreviewUrl($parsed['value']);
        }

        $this->streamCandidates($id);
    }

    /** @return array<string, mixed>|null */
    public function cachedPlaybackInfo(string $id): ?array
    {
        $cached = Cache::get('bmusic_playback_v2_'.md5($id));

        return is_array($cached) ? $cached : null;
    }

    /** @return array<string, mixed>|null */
    public function matchKnownArtist(string $query): ?array
    {
        $key = strtolower(trim($query));
        $key = preg_replace('/\s+/', ' ', $key) ?? $key;

        $artists = config('moroccan_artists', []);

        if (isset($artists[$key])) {
            return $this->enrichKnownArtist($artists[$key]);
        }

        foreach ($artists as $alias => $profile) {
            $canonical = strtolower($profile['canonical'] ?? '');
            if ($key === $canonical || str_contains($canonical, $key) || str_contains($key, $canonical)) {
                return $this->enrichKnownArtist($profile);
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $profile */
    protected function enrichKnownArtist(array $profile): array
    {
        if (empty($profile['image_url'])) {
            $canonical = (string) ($profile['canonical'] ?? 'Artist');
            $profile['image_url'] = $this->placeholderImageFor($canonical);
        }

        return $profile;
    }

    /** @return list<array<string, mixed>> */
    public function searchArtistTracks(string $canonicalName, int $limit = 20): array
    {
        $limit = min($limit, 40);
        $cacheKey = 'bmusic_artist_tracks_'.md5(strtolower($canonicalName)).'_'.$limit;

        return Cache::remember($cacheKey, $this->cacheSearchTtl, function () use ($canonicalName, $limit) {
            $known = $this->matchKnownArtist($canonicalName);
            $queries = array_slice($known['queries'] ?? [
                "{$canonicalName} official music",
                "{$canonicalName} maroc",
                $canonicalName,
            ], 0, 2);

            $tracks = [];
            foreach ($queries as $q) {
                if (count($tracks) >= $limit) {
                    break;
                }
                $need = $limit - count($tracks);
                $tracks = $this->mergeUnique($tracks, $this->performSearch($q, $need, false));
            }

            $tracks = $this->rankSongsForQuery($canonicalName, $tracks, $known);
            $tracks = $this->mergeUnique($this->searchCatalog($canonicalName, $limit), $tracks);

            return array_slice($tracks, 0, $limit);
        });
    }

    public function imageUrlForSong(array $song): string
    {
        return $this->normalizeSongImage(
            (string) ($song['id'] ?? ''),
            (string) ($song['title'] ?? 'Track'),
            (string) ($song['artist'] ?? ''),
            (string) ($song['image_url'] ?? '')
        );
    }

    protected function performSearch(string $query, int $limit, bool $applyRanking = true): array
    {
        $known = $this->matchKnownArtist($query);

        if ($known) {
            $songs = [];
            foreach (array_slice((array) ($known['queries'] ?? []), 0, 2) as $variant) {
                if (count($songs) >= $limit) {
                    break;
                }
                $need = $limit - count($songs);
                $songs = $this->mergeUnique($songs, $this->collectFromAllSources($variant, $need));
            }

            $songs = $this->rankSongsForQuery($query, $songs, $known);
            $filtered = array_values(array_filter(
                $songs,
                fn ($s) => $this->scoreSongForQuery($s, $query, $known) >= 25
            ));
            if (count($filtered) > 0) {
                $songs = $filtered;
            }
            $songs = array_slice($songs, 0, $limit);
        } else {
            $songs = [];
            foreach (array_slice($this->searchQueryVariants($query), 0, 2) as $variant) {
                if (count($songs) >= $limit) {
                    break;
                }
                $need = $limit - count($songs);
                $songs = $this->mergeUnique($songs, $this->collectFromAllSources($variant, $need));
            }

            $songs = array_slice($songs, 0, $limit);

            if ($applyRanking) {
                $songs = $this->rankSongsForQuery($query, $songs, null);
            }
        }

        $songs = $this->sortSongsByPlayability($songs);

        /** @var MaghrebMusicFilter $catalogFilter */
        $catalogFilter = app(MaghrebMusicFilter::class);
        $songs = array_values(array_filter($songs, fn ($s) => is_array($s) && $catalogFilter->passes($s)));

        foreach ($songs as $song) {
            $this->rememberSongMeta($song['id'], $song);
        }

        return $songs;
    }

    /** @return list<array<string, mixed>> */
    public function suggestionsForCountry(string $country, int $limit = 8): array
    {
        $country = trim($country) ?: 'Morocco';
        $cacheKey = 'bmusic_country_suggest_'.md5(strtolower($country)).'_'.$limit;

        return Cache::remember($cacheKey, $this->cacheSearchTtl, function () use ($country, $limit) {
            $config = config('country_music', []);
            $profile = $config[$country] ?? $config['default'] ?? ['queries' => ['popular music 2025'], 'artists' => []];

            $songs = [];

            foreach (array_slice((array) ($profile['artists'] ?? []), 0, 2) as $artist) {
                if (count($songs) >= $limit) {
                    break;
                }
                $songs = $this->mergeUnique($songs, $this->searchSongs($artist, min(3, $limit)));
            }

            foreach (array_slice((array) ($profile['queries'] ?? []), 0, 1) as $query) {
                if (count($songs) >= $limit) {
                    break;
                }
                $need = $limit - count($songs);
                $songs = $this->mergeUnique($songs, $this->performSearch($query, $need, false));
            }

            return array_slice($this->sortSongsByPlayability($songs), 0, $limit);
        });
    }

    /**
     * Home Morocco spotlight: fixed curator searches + Maghreb filter (no Indian / mantra rows).
     *
     * @return list<array<string, mixed>>
     */
    public function moroccoCuratedHomeSuggestions(int $limit = 8): array
    {
        return $this->moroccoHomeCatalog($limit);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function pickCuratedMoroccoSong(array $row, MaghrebMusicFilter $filter): ?array
    {
        $search = trim((string) ($row['search'] ?? ''));
        if ($search === '') {
            return null;
        }

        $expectArtist = mb_strtolower(trim((string) ($row['expect_artist'] ?? '')), 'UTF-8');
        $expectTitle = mb_strtolower(trim((string) ($row['expect_title'] ?? '')), 'UTF-8');

        $candidates = $this->searchSongs($search, 15);
        $passed = array_values(array_filter(
            $candidates,
            fn ($s) => is_array($s) && $filter->passes($s)
        ));
        if ($passed === []) {
            return null;
        }

        foreach ($passed as $song) {
            $blob = mb_strtolower(trim(
                (string) ($song['title'] ?? '').' '.(string) ($song['artist'] ?? '').' '.(string) ($song['album'] ?? '')
            ), 'UTF-8');
            if ($expectArtist !== '' && ! str_contains($blob, $expectArtist)) {
                continue;
            }
            if ($expectTitle !== '' && ! str_contains($blob, $expectTitle)) {
                continue;
            }

            return $song;
        }

        if ($expectArtist !== '') {
            foreach ($passed as $song) {
                $blob = mb_strtolower(trim(
                    (string) ($song['title'] ?? '').' '.(string) ($song['artist'] ?? '')
                ), 'UTF-8');
                if (str_contains($blob, $expectArtist)) {
                    return $song;
                }
            }
        }

        return $passed[0];
    }

    /** @param  list<array<string, mixed>>  $songs */
    protected function sortSongsByPlayability(array $songs): array
    {
        usort($songs, fn ($a, $b) => $this->sourcePlayPriority($a['id'] ?? '') <=> $this->sourcePlayPriority($b['id'] ?? ''));

        return $songs;
    }

    protected function sourcePlayPriority(string $id): int
    {
        return match (true) {
            str_starts_with($id, 'bm|') => -1,
            str_starts_with($id, 'dz|') => 0,
            str_starts_with($id, 'sv|') => 1,
            str_starts_with($id, 'au|') => 2,
            str_starts_with($id, 'yt|'), str_starts_with($id, 'pi|') => 2,
            default => 3,
        };
    }

    /** @return list<array<string, mixed>> */
    protected function collectFromAllSources(string $variant, int $need, bool $fast = false): array
    {
        if ($need <= 0) {
            return [];
        }

        $cacheKey = 'bmusic_collect_'.($fast ? 'fast.' : '').md5(strtolower($variant)).'_'.$need;

        return Cache::remember($cacheKey, $this->cacheSearchTtl, function () use ($variant, $need, $fast) {
            /** @var MaghrebMusicFilter $filter */
            $filter = app(MaghrebMusicFilter::class);

            // Deezer API: fast metadata for Moroccan / international artists (no API key).
            $songs = $this->deezer->searchTracks($variant, $need);
            $songs = array_values(array_filter($songs, fn ($s) => $filter->passes($s)));

            if (! $fast && count($songs) < $need) {
                $remaining = $need - count($songs);
                $yt = array_values(array_filter(
                    $this->searchYoutube($variant.' official audio', $remaining + 4),
                    fn ($s) => is_array($s) && $filter->passes($s)
                ));
                $songs = $this->mergeUnique($songs, array_slice($yt, 0, $remaining));
            }

            if (! $fast) {
                $songs = array_map(fn ($s) => $this->enrichSongWithYoutube($s), array_slice($songs, 0, $need));
            } else {
                $songs = array_slice($songs, 0, $need);
            }

            return $songs;
        });
    }

    protected function isLikelyMoroccanOrMaghrebQuery(string $query): bool
    {
        $q = mb_strtolower(trim($query), 'UTF-8');
        $hints = [
            'maroc', 'moroccan', 'maghreb', 'mocro', 'chaabi', 'gnawa', 'rai ',
            'stormy', 'elgrandetoto', 'el grande toto', 'lamjarred', 'saad',
            'lferda', 'لفرقة', 'l7or', 'douzi', 'bahaoui', 'slimani', '7liwa',
            'tagne', 'manal', 'rap maroc', 'moroccan rap',
        ];

        foreach ($hints as $h) {
            if ($h !== '' && str_contains($q, $h)) {
                return true;
            }
        }

        return false;
    }

    /** @param  list<array<string, mixed>>  $songs */
    protected function rankSongsForQuery(string $query, array $songs, ?array $known): array
    {
        $q = strtolower(trim($query));

        usort($songs, function ($a, $b) use ($q, $known) {
            return $this->scoreSongForQuery($b, $q, $known) <=> $this->scoreSongForQuery($a, $q, $known);
        });

        return $songs;
    }

    protected function scoreSongForQuery(array $song, string $query, ?array $known): int
    {
        $q = strtolower(trim($query));
        $score = 0;
        $title = strtolower((string) ($song['title'] ?? ''));
        $artist = strtolower((string) ($song['artist'] ?? ''));

        if ($known) {
            foreach ((array) ($known['match_artists'] ?? []) as $term) {
                $term = strtolower($term);
                if ($artist === $term || str_contains($artist, $term)) {
                    $score += 120;
                }
            }

            foreach ((array) ($known['boost_titles'] ?? []) as $hint) {
                if (str_contains($title, strtolower($hint))) {
                    $score += 35;
                }
            }

            $canonical = strtolower((string) ($known['canonical'] ?? ''));
            if ($artist === $canonical) {
                $score += 80;
            }
            if ($canonical !== '' && (str_contains($artist, $canonical) || str_contains($title, $canonical))) {
                $score += 40;
            }
            if ($canonical !== '' && preg_match('/^'.preg_quote($canonical, '/').'\s*[-–|]/i', $title)) {
                $score += 70;
            }
            if (preg_match('/\b(feat\.?|ft\.?|featuring)\b/i', $title) && ! str_contains(strtolower($artist), $canonical)) {
                $score -= 60;
            }

            // Penalize unrelated artists when searching a known Moroccan name
            $matchesKnown = false;
            foreach ((array) ($known['match_artists'] ?? []) as $term) {
                if (str_contains($artist, strtolower($term))) {
                    $matchesKnown = true;
                    break;
                }
            }
            if (! $matchesKnown) {
                $score -= 90;
            }
        } else {
            if ($artist === $q || str_contains($artist, $q)) {
                $score += 60;
            }
            if (str_contains($title, $q) && ! str_contains($artist, $q)) {
                $score -= 40;
            }
        }

        if (str_contains($title, $q)) {
            $score += 20;
        }

        if (str_starts_with((string) ($song['id'] ?? ''), 'sv|')) {
            $score += 40;
        }

        if (str_starts_with((string) ($song['id'] ?? ''), 'au|')) {
            $score += 35;
        }

        if (str_starts_with((string) ($song['id'] ?? ''), 'yt|')) {
            $score += 5;
        }

        return $score;
    }

    public function fetchArtistCoverImage(string $name, array $queries): string
    {
        foreach ($queries as $q) {
            $songs = $this->searchPiped($q, 1);
            if (empty($songs)) {
                $songs = $this->searchYoutube($q, 1);
            }
            if (! empty($songs[0]['image_url'])) {
                return $this->imageUrlForSong($songs[0]);
            }
        }

        return $this->placeholderImageFor($name);
    }

    protected function normalizeSongImage(string $id, string $title, string $artist, string $image): string
    {
        if (preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
            return $this->youtubeThumb($m[1]);
        }

        $image = trim($image);

        if ($image !== '') {
            if (str_starts_with($image, '//')) {
                $image = 'https:'.$image;
            }
            $image = str_replace('http://', 'https://', $image);

            if (str_contains($image, '150x150')) {
                $image = str_replace('150x150', '500x500', $image);
            }

            if (! str_contains($image, 'ui-avatars.com')) {
                return $image;
            }
        }

        if (preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
            return $this->youtubeThumb($m[1]);
        }

        return $this->placeholderImageFor($title ?: $artist);
    }

    protected function sanitizeImageUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return $this->placeholderImage();
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        return str_replace('http://', 'https://', $url);
    }

    protected function placeholderImageFor(string $name): string
    {
        return 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=0A0A0A&color=B50938&size=512&bold=true';
    }

    /** @return list<string> */
    protected function searchQueryVariants(string $query): array
    {
        $q = trim($query);
        $variants = [$q, "{$q} official", "{$q} music", "{$q} song"];

        $moroccan = [
            'stormy', 'elgrandetoto', 'el grandetoto', 'el grande toto', 'toto',
            'saad lamjarred', 'l7or', 'mounim slimani', '7liwa', 'don bigg',
            'tagne', 'aymane serhani', 'muslim', 'shobee', 'moroccan', 'maroc', 'مغربي',
        ];
        $lower = strtolower($q);

        foreach ($moroccan as $hint) {
            if ($lower === $hint || str_contains($lower, $hint)) {
                $variants[] = "{$q} maroc";
                $variants[] = "{$q} moroccan rap";
                $variants[] = "{$q} rap maroc";
                $variants[] = "{$q} official";
                $variants[] = "{$q} مغربي";
                if (str_contains($lower, 'stormy')) {
                    $variants[] = 'Stormy PER LA VITA';
                    $variants[] = 'Stormy maroc rap';
                }
                if (str_contains($lower, 'elgrandetoto') || str_contains($lower, 'toto')) {
                    $variants[] = 'ElGrandeToto maroc';
                    $variants[] = 'El Grande Toto rap';
                }
                break;
            }
        }

        if (preg_match('/[\x{0600}-\x{06FF}]/u', $q)) {
            $variants[] = "{$q} arabic song";
        }

        return array_slice(array_values(array_unique($variants)), 0, 4);
    }

    public function trending(string $query, int $limit = 12): array
    {
        $normalized = strtolower(trim($query));

        $queries = match (true) {
            in_array($normalized, ['trending', 'trending songs 2025'], true) => [
                'trending music 2025',
                'popular songs today',
                'hits 2025',
            ],
            in_array($normalized, ['top charts', 'top charts this week'], true) => [
                'top hits 2025',
                'billboard hot 100',
            ],
            $normalized === 'new releases' => ['new music releases 2025', 'new songs'],
            default => [$query, "{$query} official music video"],
        };

        foreach ($queries as $search) {
            $songs = $this->searchSongs($search, $limit);
            if (count($songs) >= min(4, $limit)) {
                return array_slice($songs, 0, $limit);
            }
        }

        return $this->searchSongs($query, $limit);
    }

    public function homeTrending(int $limit = 12): array
    {
        return Cache::remember('bmusic_home_trending_v6', $this->cacheSearchTtl, fn () => $this->trending('trending', $limit));
    }

    public function homeRecommended(int $limit = 8): array
    {
        return Cache::remember('bmusic_home_recommended_v6', $this->cacheSearchTtl, function () use ($limit) {
            return array_slice(
                $this->searchSongs('Stormy ElGrandeToto Saad Lamjarred moroccan hits 2025', $limit),
                0,
                $limit
            );
        });
    }

    public function getSong(string $id): ?array
    {
        $cacheKey = 'bmusic_song_detail_'.md5($id);

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $parsed = $this->parseId($id);
        if (! $parsed) {
            return null;
        }

        $song = match ($parsed['source']) {
            'bm' => $this->catalogSongById($id),
            'dz' => $this->deezer->track($parsed['value']),
            'yt' => $this->fetchYoutubeMeta($parsed['value']),
            'au' => $this->fetchAudiusMeta($parsed['value']),
            'pi' => $this->fetchPipedMeta($parsed['value']),
            'sv' => $this->fetchSaavnMeta($parsed['value']),
            default => null,
        };

        if (! $song) {
            return null;
        }

        $song = $this->enrichSongWithYoutube($song);
        $this->rememberSongMeta($id, $song);

        $playUrl = $this->playerUrl($id);
        $song['stream_url'] = $playUrl;
        $song['media_url'] = $playUrl;
        $song['source'] = explode('|', $id)[0] ?? '';

        Cache::put($cacheKey, $song, $this->cacheSongTtl);

        return $song;
    }

    /** @return list<string> Upstream URLs to try (best first). */
    public function streamCandidates(string $id): array
    {
        $cacheKey = 'bmusic_stream_candidates_'.md5($id);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        $built = $this->buildStreamCandidates($id);
        if ($built !== []) {
            Cache::put($cacheKey, $built, $this->cacheStreamTtl);
        }

        return $built;
    }

    /** @return list<string> */
    protected function buildStreamCandidates(string $id): array
    {
        $parsed = $this->parseId($id);
        if (! $parsed) {
            return [];
        }

        $meta = Cache::get($this->metaCacheKey($id)) ?? [];
        $title = $meta['title'] ?? '';
        $artist = $meta['artist'] ?? '';

        $urls = [];

        if ($parsed['source'] === 'dz') {
            $preview = $this->deezerPreviewUrl($parsed['value']);
            if (is_string($preview) && str_starts_with($preview, 'http')) {
                array_unshift($urls, $preview);
            }
            $catalogYt = $this->catalogYoutubeIdFor($parsed, $id);
            if ($catalogYt) {
                foreach ($this->collectYoutubePlaybackUrls($catalogYt) as $stream) {
                    $urls[] = $stream;
                }
            }
        }

        if ($parsed['source'] === 'bm') {
            $direct = $this->catalogUpstreamUrl($id);
            if ($direct) {
                return [$direct];
            }
        }

        $catalogStream = $this->catalogStreamForMeta($title, $artist);
        if ($catalogStream && str_starts_with($catalogStream, 'http')) {
            $urls[] = $catalogStream;
        }

        if ($parsed['source'] === 'sv') {
            $cached = Cache::get('bmusic_upstream_sv_'.$parsed['value']);
            if (is_string($cached) && str_starts_with($cached, 'http')) {
                $urls[] = $cached;
            }
            $primary = $this->resolveSaavnStream($parsed['value']);
            if ($primary) {
                array_unshift($urls, $primary);
            }
        } elseif (in_array($parsed['source'], ['yt', 'pi'], true)) {
            $urls = array_merge($urls, $this->collectYoutubePlaybackUrls($parsed['value']));
        } elseif ($parsed['source'] === 'au') {
            $au = $this->resolveAudiusStream($parsed['value']);
            if ($au) {
                $urls[] = $au;
            }
        } else {
            $primary = $this->resolveStreamForSource($parsed['source'], $parsed['value']);
            if ($primary) {
                $urls[] = $primary;
            }
        }

        // Only hit search APIs on play when direct resolution failed
        if (empty($urls)) {
            $query = trim("{$artist} {$title}");
            if ($query === '') {
                if ($parsed['source'] === 'sv') {
                    $fetched = $this->fetchSaavnMeta($parsed['value']);
                    if ($fetched) {
                        $title = $fetched['title'] ?? '';
                        $artist = $fetched['artist'] ?? '';
                        $this->rememberSongMeta($id, $fetched);
                        $query = trim("{$artist} {$title}");
                    }
                } elseif (in_array($parsed['source'], ['yt', 'pi'], true)) {
                    $metaSong = $this->fetchYoutubeMeta($parsed['value']);
                    if ($metaSong) {
                        $title = $metaSong['title'] ?? '';
                        $artist = $metaSong['artist'] ?? '';
                        $this->rememberSongMeta($id, $metaSong);
                        $query = trim("{$artist} {$title}");
                    }
                }
            }

            if ($query !== '') {
                foreach ($this->searchYoutube($query.' official audio', 2) as $ytSong) {
                    $ytParsed = $this->parseId((string) ($ytSong['id'] ?? ''));
                    if (! $ytParsed || ! in_array($ytParsed['source'], ['yt', 'pi'], true)) {
                        continue;
                    }
                    $streams = $this->collectYoutubePlaybackUrls($ytParsed['value']);
                    if ($streams !== []) {
                        foreach ($streams as $stream) {
                            $urls[] = $stream;
                        }
                        break;
                    }
                }
            }
        }

        if ($urls === []) {
            $alt = $this->findDirectStreamByMeta($title, $artist);
            if ($alt !== null) {
                $urls[] = $alt;
            }
        }

        foreach (config('music.fallback_stream_urls', []) as $fallback) {
            if (is_string($fallback) && str_starts_with($fallback, 'http')) {
                $urls[] = $fallback;
                break;
            }
        }

        return array_values(array_unique(array_filter($urls)));
    }

    protected function findDirectStreamByMeta(string $title, string $artist): ?string
    {
        $query = trim("{$artist} {$title}");
        if ($query === '' || mb_strlen($query) < 2) {
            return null;
        }

        foreach ($this->searchAudius($query.' official', 2) as $song) {
            $parsed = $this->parseId((string) ($song['id'] ?? ''));
            if ($parsed && $parsed['source'] === 'au') {
                $url = $this->resolveAudiusStream($parsed['value']);
                if ($url) {
                    return $url;
                }
            }
        }

        foreach ($this->searchSaavn($query, 2) as $song) {
            $parsed = $this->parseId((string) ($song['id'] ?? ''));
            if ($parsed && $parsed['source'] === 'sv') {
                $url = $this->resolveSaavnStream($parsed['value']);
                if ($url) {
                    return $url;
                }
            }
        }

        return null;
    }

    public function resolveStreamUrl(string $id): ?string
    {
        $candidates = $this->streamCandidates($id);

        return $candidates[0] ?? null;
    }

    protected function resolveStreamForSource(string $source, string $value): ?string
    {
        return match ($source) {
            'bm' => $this->catalogUpstreamUrl('bm|'.$value),
            'au' => $this->resolveAudiusStream($value),
            'yt', 'pi' => $this->resolveYoutubeStream($value),
            'sv' => $this->resolveSaavnStream($value),
            'dz' => $this->resolveDeezerStream($value),
            default => null,
        };
    }

    public function rememberSongMeta(string $id, array $song): void
    {
        Cache::put($this->metaCacheKey($id), [
            'title' => $song['title'] ?? '',
            'artist' => $song['artist'] ?? '',
        ], 3600);
    }

    protected function metaCacheKey(string $id): string
    {
        return 'bmusic_meta_'.md5($id);
    }

    protected function searchYoutube(string $query, int $limit): array
    {
        $clients = [
            array_merge(config('music.innertube.client', []), ['hl' => 'fr', 'gl' => 'MA']),
            ['clientName' => 'ANDROID', 'clientVersion' => '19.11.43', 'hl' => 'en', 'gl' => 'US'],
            config('music.innertube.client', []),
        ];

        foreach ($clients as $client) {
            try {
                $response = $this->http()->post(config('music.innertube.search'), [
                    'context' => ['client' => $client],
                    'query' => $query,
                    'params' => 'EgWKAQIIAWoKEAkQBRAFEAMQBA%3D%3D',
                ]);

                if (! $response->successful()) {
                    continue;
                }

                $songs = [];
                $this->collectYoutubeRenderers($response->json(), $songs, $limit);

                if (! empty($songs)) {
                    return $songs;
                }
            } catch (\Throwable $e) {
                Log::debug('YouTube search failed', ['query' => $query, 'error' => $e->getMessage()]);
            }
        }

        return [];
    }

    protected function searchDeezer(string $query, int $limit): array
    {
        try {
            $response = $this->http()->get('https://api.deezer.com/search', ['q' => $query, 'limit' => $limit]);
            if (! $response->successful()) {
                return [];
            }

            $songs = [];
            foreach ($response->json('data') ?? [] as $track) {
                $songs[] = $this->formatSong(
                    'dz|'.($track['id'] ?? ''),
                    (string) ($track['title'] ?? 'Unknown'),
                    (string) ($track['artist']['name'] ?? 'Unknown'),
                    (string) ($track['album']['cover_big'] ?? $track['album']['cover_medium'] ?? $this->placeholderImage()),
                    (int) ($track['duration'] ?? 0)
                );
            }

            return array_values(array_filter($songs, fn ($s) => $s['id'] !== 'dz|'));
        } catch (\Throwable $e) {
            Log::debug('Deezer search failed', ['query' => $query]);

            return [];
        }
    }

    protected function collectYoutubeRenderers(mixed $node, array &$songs, int $limit): void
    {
        if (count($songs) >= $limit || ! is_array($node)) {
            return;
        }

        $videoId = $node['videoId'] ?? $node['playlistItemData']['videoId'] ?? null;

        if ($videoId) {
            $title = $node['title']['runs'][0]['text']
                ?? $node['title']['simpleText']
                ?? null;
            if ($title) {
                $thumb = $this->pickThumbnail($node['thumbnail']['thumbnails'] ?? $node['thumbnail'] ?? []);
                if (str_contains($thumb, 'ui-avatars.com')) {
                    $thumb = $this->youtubeThumb($videoId);
                }

                $songs[] = $this->formatSong(
                    'yt|'.$videoId,
                    $title,
                    $this->youtubeArtist($node),
                    $thumb,
                    $this->parseDurationText($node['lengthText']['simpleText'] ?? $node['lengthText']['runs'][0]['text'] ?? null)
                );
            }
        }

        foreach ($node as $value) {
            if (count($songs) >= $limit) {
                break;
            }
            if (is_array($value)) {
                $this->collectYoutubeRenderers($value, $songs, $limit);
            }
        }
    }

    protected function searchAudius(string $query, int $limit): array
    {
        foreach ($this->audiusHosts as $host) {
            try {
            $response = $this->http()->get("{$host}/v1/tracks/search", [
                'query' => $query,
                'limit' => $limit,
                'app_name' => 'BMusic',
            ]);

            if (! $response->successful()) {
                continue;
            }

            $tracks = $response->json('data') ?? [];
            $songs = [];
            foreach ($tracks as $track) {
                $song = $this->normalizeAudiusTrack($track);
                if ($song) {
                    $songs[] = $song;
                }
            }

            if (! empty($songs)) {
                return $songs;
            }
            } catch (\Throwable $e) {
                Log::debug('Audius search failed', ['host' => $host, 'error' => $e->getMessage()]);
            }
        }

        return [];
    }

    protected function audiusTrending(int $limit): array
    {
        foreach ($this->audiusHosts as $host) {
            try {
            $response = $this->http()->get("{$host}/v1/tracks/trending", [
                'limit' => $limit,
                'app_name' => 'BMusic',
            ]);

            if (! $response->successful()) {
                continue;
            }

            $songs = [];
            foreach ($response->json('data') ?? [] as $track) {
                $song = $this->normalizeAudiusTrack($track);
                if ($song) {
                    $songs[] = $song;
                }
            }

            if (! empty($songs)) {
                return $songs;
            }
            } catch (\Throwable $e) {
                Log::debug('Audius trending failed', ['host' => $host]);
            }
        }

        return [];
    }

    protected function searchPiped(string $query, int $limit): array
    {
        foreach ($this->pipedHosts as $host) {
            foreach (['music_songs', 'videos', null] as $filter) {
                try {
                    $params = ['q' => $query];
                    if ($filter) {
                        $params['filter'] = $filter;
                    }

                    $response = $this->http()->get("{$host}/search", $params);
                    if (! $response->successful()) {
                        continue;
                    }

                    $songs = [];
                    foreach (array_slice($response->json('items') ?? [], 0, $limit * 2) as $item) {
                        if (empty($item['url'])) {
                            continue;
                        }
                        $videoId = $this->extractYoutubeId((string) $item['url']);
                        if (! $videoId) {
                            continue;
                        }
                        $thumb = (string) ($item['thumbnail'] ?? '');
                        if ($thumb === '') {
                            $thumb = $this->youtubeThumb($videoId);
                        }

                        $uploader = trim((string) ($item['uploaderName'] ?? $item['uploader'] ?? ''));
                        if ($uploader === '' || strcasecmp($uploader, 'YouTube') === 0) {
                            $uploader = 'Unknown artist';
                        }

                        $songs[] = $this->formatSong(
                            'yt|'.$videoId,
                            (string) ($item['title'] ?? 'Unknown'),
                            $uploader,
                            $thumb,
                            (int) ($item['duration'] ?? 0)
                        );
                        if (count($songs) >= $limit) {
                            break;
                        }
                    }

                    if (! empty($songs)) {
                        return array_slice($songs, 0, $limit);
                    }
                } catch (\Throwable $e) {
                    Log::debug('Piped search failed', ['host' => $host, 'filter' => $filter]);
                }
            }
        }

        return [];
    }

    protected function searchSaavn(string $query, int $limit): array
    {
        foreach ($this->saavnHosts as $base) {
            $base = rtrim($base, '/');
            $endpoints = [
                "{$base}/search/songs?query=".urlencode($query)."&limit={$limit}",
                "{$base}/search?query=".urlencode($query)."&type=song&limit={$limit}",
            ];

            foreach ($endpoints as $endpoint) {
                try {
                    $response = $this->httpGet()->get($endpoint);

                    if (! $response->successful()) {
                        continue;
                    }

                    $json = $response->json();
                    $results = $json['data']['results'] ?? $json['data'] ?? $json['results'] ?? [];

                    if (! is_array($results)) {
                        continue;
                    }

                    $songs = [];
                    foreach ($results as $raw) {
                        $normalized = $this->normalizeSaavnTrack(is_array($raw) ? $raw : []);
                        if ($normalized) {
                            $songs[] = $normalized;
                        }
                    }

                    if (! empty($songs)) {
                        return array_slice($songs, 0, $limit);
                    }
                } catch (\Throwable $e) {
                    Log::debug('Saavn search failed', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
                }
            }
        }

        return [];
    }

    /**
     * Direct playable URLs for a YouTube video (several mirrors — first may expire quickly).
     *
     * @return list<string>
     */
    public function collectYoutubePlaybackUrls(string $videoId): array
    {
        $videoId = trim($videoId);
        if ($videoId === '' || strlen($videoId) !== 11) {
            return [];
        }

        $cacheKey = 'bmusic_yt_urls_v2_'.md5($videoId);

        return Cache::remember($cacheKey, 900, fn () => $this->discoverYoutubePlaybackUrls($videoId));
    }

    /** @return list<string> */
    protected function discoverYoutubePlaybackUrls(string $videoId): array
    {
        $urls = [];

        foreach ($this->pipedHosts as $host) {
            $u = $this->pipedAudioUrl($host, $videoId);
            if ($u) {
                $urls[] = $u;
            }
        }

        $u = $this->invidiousAudioUrl($videoId);
        if ($u) {
            $urls[] = $u;
        }

        $u = $this->innertubeAudioUrl($videoId);
        if ($u) {
            $urls[] = $u;
        }

        return array_values(array_unique(array_filter($urls)));
    }

    protected function resolveYoutubeStream(string $videoId): ?string
    {
        $urls = $this->collectYoutubePlaybackUrls($videoId);

        return $urls[0] ?? null;
    }

    protected function invidiousAudioUrl(string $videoId): ?string
    {
        foreach ($this->invidiousHosts as $host) {
            try {
                $response = $this->http()->get(rtrim($host, '/')."/api/v1/videos/{$videoId}");
                if (! $response->successful()) {
                    continue;
                }

                $candidates = array_merge(
                    $response->json('adaptiveFormats') ?? [],
                    $response->json('formatStreams') ?? []
                );

                $audio = [];
                foreach ($candidates as $format) {
                    $streamUrl = $format['url'] ?? null;
                    if (! $streamUrl || ! empty($format['signatureCipher'])) {
                        continue;
                    }
                    $type = strtolower((string) ($format['type'] ?? $format['container'] ?? ''));
                    if (str_contains($type, 'audio') || str_contains($type, 'm4a') || str_contains($type, 'mp3')) {
                        $audio[] = $format;
                    }
                }

                usort($audio, fn ($a, $b) => (int) ($b['bitrate'] ?? 0) <=> (int) ($a['bitrate'] ?? 0));

                if (! empty($audio[0]['url'])) {
                    return (string) $audio[0]['url'];
                }
            } catch (\Throwable $e) {
                Log::debug('Invidious stream failed', ['host' => $host, 'video' => $videoId]);
            }
        }

        return null;
    }

    protected function pipedAudioUrl(string $host, string $videoId): ?string
    {
        try {
            $response = $this->http()->get(rtrim($host, '/')."/streams/{$videoId}");
            if (! $response->successful()) {
                return null;
            }

            $streams = $response->json('audioStreams') ?? [];
            if ($streams === []) {
                $streams = $response->json('videoStreams') ?? [];
            }
            if ($streams === []) {
                return null;
            }

            usort($streams, fn ($a, $b) => (int) ($a['bitrate'] ?? 0) <=> (int) ($b['bitrate'] ?? 0));

            foreach ($streams as $stream) {
                $url = $stream['url'] ?? null;
                if ($url && str_starts_with((string) $url, 'http')) {
                    return $url;
                }
            }

            return null;
        } catch (\Throwable $e) {
            Log::debug('Piped stream failed', ['host' => $host, 'video' => $videoId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    protected function innertubeAudioUrl(string $videoId): ?string
    {
        $clients = [
            ['clientName' => 'ANDROID', 'clientVersion' => '19.11.43', 'androidSdkVersion' => 30, 'hl' => 'en', 'gl' => 'US'],
            ['clientName' => 'IOS', 'clientVersion' => '19.45.4', 'deviceModel' => 'iPhone14,3', 'hl' => 'en', 'gl' => 'US'],
            ['clientName' => 'TV_EMBEDDED', 'clientVersion' => '2.0', 'hl' => 'en', 'gl' => 'US'],
            ['clientName' => 'WEB', 'clientVersion' => '2.20250201.00.00', 'hl' => 'en', 'gl' => 'US'],
        ];

        foreach ($clients as $client) {
            try {
                $response = $this->http()->post(config('music.innertube.player'), [
                    'context' => ['client' => $client],
                    'videoId' => $videoId,
                    'contentCheckOk' => true,
                    'racyCheckOk' => true,
                ]);

                if (! $response->successful()) {
                    continue;
                }

                $formats = array_merge(
                    $response->json('streamingData.adaptiveFormats') ?? [],
                    $response->json('streamingData.formats') ?? []
                );

                $audioUrls = [];
                $videoUrls = [];

                foreach ($formats as $format) {
                    if (empty($format['url']) || ! empty($format['signatureCipher'])) {
                        continue;
                    }
                    $mime = (string) ($format['mimeType'] ?? '');
                    if (str_starts_with($mime, 'audio/')) {
                        $audioUrls[] = ['url' => $format['url'], 'bitrate' => (int) ($format['bitrate'] ?? 0)];
                    } elseif (str_contains($mime, 'video/mp4')) {
                        $videoUrls[] = ['url' => $format['url'], 'bitrate' => (int) ($format['bitrate'] ?? 0)];
                    }
                }

                usort($audioUrls, fn ($a, $b) => $a['bitrate'] <=> $b['bitrate']);
                foreach ($audioUrls as $row) {
                    if (! empty($row['url']) && ($row['bitrate'] ?? 0) >= 96000) {
                        return $row['url'];
                    }
                }
                if (! empty($audioUrls[0]['url'])) {
                    return $audioUrls[0]['url'];
                }

                usort($videoUrls, fn ($a, $b) => $a['bitrate'] <=> $b['bitrate']);
                if (! empty($videoUrls[0]['url'])) {
                    return $videoUrls[0]['url'];
                }
            } catch (\Throwable $e) {
                Log::debug('Innertube player failed', ['video' => $videoId, 'error' => $e->getMessage()]);
            }
        }

        return null;
    }

    protected function resolveAudiusStream(string $trackId): ?string
    {
        foreach ($this->audiusHosts as $host) {
            try {
                $response = $this->http()->withOptions(['allow_redirects' => false])
                    ->get("{$host}/v1/tracks/{$trackId}/stream", ['app_name' => 'BMusic']);

                if (in_array($response->status(), [301, 302, 307, 308], true)) {
                    return $response->header('Location');
                }

                if ($response->successful() && filter_var($response->body(), FILTER_VALIDATE_URL)) {
                    return trim($response->body());
                }
            } catch (\Throwable $e) {
                Log::debug('Audius stream failed', ['host' => $host, 'track' => $trackId]);
            }
        }

        return null;
    }

    protected function resolveDeezerStream(string $trackId): ?string
    {
        try {
            $response = $this->http()->get("https://api.deezer.com/track/{$trackId}");
            if (! $response->successful()) {
                return null;
            }

            return $response->json('preview')
                ?? $response->json('link')
                ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function fetchDeezerMeta(string $trackId): ?array
    {
        try {
            $response = $this->http()->get("https://api.deezer.com/track/{$trackId}");
            if (! $response->successful()) {
                return null;
            }

            $track = $response->json();

            return $this->formatSong(
                'dz|'.$trackId,
                (string) ($track['title'] ?? 'Unknown'),
                (string) ($track['artist']['name'] ?? 'Unknown'),
                (string) ($track['album']['cover_big'] ?? $this->placeholderImage()),
                (int) ($track['duration'] ?? 0)
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function resolveSaavnStream(string $songId): ?string
    {
        $cached = Cache::get('bmusic_upstream_sv_'.$songId);
        if (is_string($cached) && str_starts_with($cached, 'http')) {
            return $cached;
        }

        foreach ($this->saavnHosts as $base) {
            $response = $this->httpGet()->get(rtrim($base, '/')."/songs/{$songId}");
            if (! $response->successful()) {
                continue;
            }

            $song = $response->json('data.0') ?? $response->json('data');
            $normalized = $this->normalizeSaavnTrack(is_array($song) ? $song : []);

            if (! $normalized) {
                continue;
            }

            $url = $normalized['_direct_url'] ?? $normalized['media_url'] ?? null;
            if ($url) {
                Cache::put('bmusic_upstream_sv_'.$songId, $url, 3600);
            }

            return $url;
        }

        return null;
    }

    protected function fetchYoutubeMeta(string $videoId): ?array
    {
        $thumb = $this->youtubeThumb($videoId);

        $pipedMeta = $this->fetchPipedStreamMeta($videoId);
        if ($pipedMeta !== null) {
            return $pipedMeta;
        }

        try {
            $oe = Http::withoutVerifying()
                ->connectTimeout(4)
                ->timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                    'Accept' => 'application/json',
                ])
                ->get('https://www.youtube.com/oembed', [
                    'url' => 'https://www.youtube.com/watch?v='.$videoId,
                    'format' => 'json',
                ]);

            if ($oe->successful()) {
                $j = $oe->json();

                return $this->formatSong(
                    'yt|'.$videoId,
                    (string) ($j['title'] ?? 'Unknown title'),
                    (string) ($j['author_name'] ?? 'Unknown artist'),
                    $thumb,
                    0
                );
            }
        } catch (\Throwable $e) {
            Log::debug('YouTube oEmbed failed', ['video' => $videoId, 'error' => $e->getMessage()]);
        }

        $results = $this->searchYoutube($videoId, 1);
        foreach ($results as $song) {
            if (str_ends_with($song['id'], $videoId)) {
                return $song;
            }
        }

        return $this->formatSong(
            'yt|'.$videoId,
            'Unknown title',
            'Unknown artist',
            $thumb,
            0
        );
    }

    protected function fetchAudiusMeta(string $trackId): ?array
    {
        foreach ($this->audiusHosts as $host) {
            $response = $this->http()->get("{$host}/v1/tracks/{$trackId}", ['app_name' => 'BMusic']);
            if ($response->successful()) {
                return $this->normalizeAudiusTrack($response->json('data'));
            }
        }

        return null;
    }

    protected function fetchPipedMeta(string $videoId): ?array
    {
        return $this->fetchPipedStreamMeta($videoId) ?? $this->fetchYoutubeMeta($videoId);
    }

    protected function fetchPipedStreamMeta(string $videoId): ?array
    {
        foreach ($this->pipedHosts as $host) {
            try {
                $response = $this->http()->get(rtrim($host, '/')."/streams/{$videoId}");
                if (! $response->successful()) {
                    continue;
                }

                $data = $response->json();
                $title = trim((string) ($data['title'] ?? ''));
                if ($title === '') {
                    continue;
                }

                $uploader = trim((string) ($data['uploader'] ?? $data['uploaderName'] ?? ''));
                if ($uploader === '' || strcasecmp($uploader, 'YouTube') === 0) {
                    $uploader = 'Unknown artist';
                }

                $thumb = (string) ($data['thumbnailUrl'] ?? $data['thumbnail'] ?? '');
                if ($thumb === '') {
                    $thumb = $this->youtubeThumb($videoId);
                }

                return $this->formatSong(
                    'yt|'.$videoId,
                    $title,
                    $uploader,
                    $thumb,
                    (int) ($data['duration'] ?? 0)
                );
            } catch (\Throwable $e) {
                Log::debug('Piped stream meta failed', ['host' => $host, 'video' => $videoId]);
            }
        }

        return null;
    }

    /** True when the browser can load the URL directly (skip slow proxy). */
    public function isDirectPlayableSource(string $id): bool
    {
        $parsed = $this->parseId($id);

        return $parsed && in_array($parsed['source'], ['bm', 'dz', 'sv', 'au'], true);
    }

    protected function fetchSaavnMeta(string $songId): ?array
    {
        foreach ($this->saavnHosts as $base) {
            $response = $this->httpGet()->get(rtrim($base, '/')."/songs/{$songId}");
            if ($response->successful()) {
                $song = $response->json('data.0') ?? $response->json('data');

                return $this->normalizeSaavnTrack(is_array($song) ? $song : []);
            }
        }

        return null;
    }

    protected function normalizeAudiusTrack(?array $track): ?array
    {
        if (empty($track['id'])) {
            return null;
        }

        return $this->formatSong(
            'au|'.$track['id'],
            (string) ($track['title'] ?? 'Unknown'),
            (string) ($track['user']['name'] ?? 'Audius'),
            $this->pickArtwork($track['artwork'] ?? []),
            (int) ($track['duration'] ?? 0)
        );
    }

    protected function normalizeSaavnTrack(array $song): ?array
    {
        $id = $song['id'] ?? null;
        $title = $song['title'] ?? $song['name'] ?? null;
        if (! $id || ! $title) {
            return null;
        }

        $download = $this->saavnDownloadUrl($song);

        $formatted = $this->formatSong(
            'sv|'.$id,
            (string) $title,
            (string) ($song['subtitle'] ?? $song['primaryArtists'] ?? $song['artists']['primary'][0]['name'] ?? 'Unknown Artist'),
            $this->pickThumbnail($song['image'] ?? []),
            (int) ($song['duration'] ?? $song['more_info']['duration'] ?? 0)
        );

        if ($download) {
            $formatted['_direct_url'] = $download;
            Cache::put('bmusic_upstream_sv_'.$id, $download, 3600);
        }

        return $formatted;
    }

    protected function saavnDownloadUrl(array $song): ?string
    {
        $candidates = [];

        if (! empty($song['downloadUrl']) && is_array($song['downloadUrl'])) {
            foreach ($song['downloadUrl'] as $entry) {
                if (! empty($entry['link'])) {
                    $candidates[] = [
                        'url' => (string) $entry['link'],
                        'bitrate' => (int) ($entry['bitrate'] ?? 0),
                    ];
                }
            }
        }

        if (! empty($song['media_url'])) {
            $candidates[] = ['url' => (string) $song['media_url'], 'bitrate' => 999];
        }

        usort($candidates, fn ($a, $b) => $b['bitrate'] <=> $a['bitrate']);

        foreach ($candidates as $c) {
            $url = str_replace('http://', 'https://', $c['url']);
            if (str_starts_with($url, 'https://')) {
                return $url;
            }
        }

        return null;
    }

    protected function formatSong(string $id, string $title, string $artist, string $image, int $duration): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'artist' => $artist,
            'album' => 'BMusic',
            'duration' => $duration,
            'duration_formatted' => $this->formatDuration($duration),
            'image_url' => $this->normalizeSongImage($id, $title, $artist, $image),
            'media_url' => null,
        ];
    }

    protected function parseId(string $id): ?array
    {
        if (preg_match('/^(bm|yt|au|pi|sv|dz)\|(.+)$/', $id, $m)) {
            return ['source' => $m[1], 'value' => $m[2]];
        }

        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $id)) {
            return ['source' => 'yt', 'value' => $id];
        }

        return null;
    }

    protected function http()
    {
        return Http::withoutVerifying()
            ->connectTimeout($this->connectTimeout)
            ->timeout($this->timeout)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);
    }

    protected function httpGet()
    {
        return Http::withoutVerifying()
            ->connectTimeout($this->connectTimeout)
            ->timeout($this->timeout)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
            ]);
    }

    protected function mergeUnique(array $existing, array $more): array
    {
        $ids = array_column($existing, 'id');
        foreach ($more as $song) {
            if (! in_array($song['id'], $ids, true)) {
                $existing[] = $song;
                $ids[] = $song['id'];
            }
        }

        return $existing;
    }

    protected function youtubeArtist(array $node): string
    {
        return $node['ownerText']['runs'][0]['text']
            ?? $node['longBylineText']['runs'][0]['text']
            ?? $node['shortBylineText']['runs'][0]['text']
            ?? 'YouTube';
    }

    protected function pickThumbnail(array|string $thumbs): string
    {
        if (is_string($thumbs)) {
            return $this->sanitizeImageUrl($thumbs);
        }

        if (empty($thumbs)) {
            return $this->placeholderImage();
        }

        if (isset($thumbs['url']) && is_string($thumbs['url'])) {
            return $this->sanitizeImageUrl($thumbs['url']);
        }

        if (isset($thumbs['link']) && is_string($thumbs['link'])) {
            return $this->sanitizeImageUrl($thumbs['link']);
        }

        $list = array_values($thumbs);
        usort($list, function ($a, $b) {
            $qa = is_array($a) ? (int) preg_replace('/\D/', '', (string) ($a['quality'] ?? '0')) : 0;
            $qb = is_array($b) ? (int) preg_replace('/\D/', '', (string) ($b['quality'] ?? '0')) : 0;

            return $qb <=> $qa;
        });

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            if (! empty($entry['link'])) {
                return $this->sanitizeImageUrl((string) $entry['link']);
            }
            if (! empty($entry['url'])) {
                return $this->sanitizeImageUrl((string) $entry['url']);
            }
        }

        $last = end($list);

        return is_array($last)
            ? $this->sanitizeImageUrl((string) ($last['url'] ?? $last['link'] ?? $this->placeholderImage()))
            : $this->placeholderImage();
    }

    protected function pickArtwork(array $artwork): string
    {
        if (isset($artwork['1000x1000'])) {
            return (string) $artwork['1000x1000'];
        }

        if (isset($artwork['480x480'])) {
            return (string) $artwork['480x480'];
        }

        return $this->placeholderImage();
    }

    protected function placeholderImage(): string
    {
        return 'https://ui-avatars.com/api/?name=BMusic&background=0B1D3A&color=B50938&size=256&bold=true';
    }

    public function youtubeThumb(string $videoId): string
    {
        return "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg";
    }

    protected function extractYoutubeId(string $url): ?string
    {
        if (preg_match('/(?:v=|\/)([a-zA-Z0-9_-]{11})/', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    protected function parseDurationText(?string $text): int
    {
        if (! $text) {
            return 0;
        }

        $parts = array_map('intval', explode(':', $text));

        return match (count($parts)) {
            3 => $parts[0] * 3600 + $parts[1] * 60 + $parts[2],
            2 => $parts[0] * 60 + $parts[1],
            default => (int) $text,
        };
    }

    protected function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0:00';
        }

        $minutes = intdiv($seconds, 60);
        $secs = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $secs);
    }
}
