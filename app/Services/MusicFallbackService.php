<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Multi-source playback resolver — tries APIs in order until audio works.
 */
class MusicFallbackService
{
    public const PREFIX_MUSICAPI = 'ma|';

    public const PREFIX_YUTIFY = 'yu|';

    public const PREFIX_SPOTIFY = 'sp|';

    public const PREFIX_YOUTUBE = 'yt|';

    /** @var list<string> */
    protected array $apis;

    protected int $cacheTtl;

    protected int $timeout;

    public function __construct(
        protected MusicApiService $musicApi,
        protected MusicService $music,
    ) {
        $this->apis = (array) config('music.fallback.apis', [
            'musicapi',
            'yutify',
            'spotify_rapid',
            'youtube_embed',
        ]);
        $this->cacheTtl = (int) config('music.fallback.cache_ttl', 86400);
        $this->timeout = (int) config('music.fallback.timeout', 6);
    }

    /**
     * Resolve playback for a track (cached 24h on success).
     *
     * @return array<string, mixed>
     */
    public function resolvePlayback(string $title, string $artist, ?string $id = null, bool $forceRefresh = false): array
    {
        $title = trim($title);
        $artist = trim($artist);
        $query = trim("{$artist} {$title}");
        $cacheKey = 'bmusic.fallback.v1.'.md5(mb_strtolower($query.'|'.($id ?? '')));

        if (! $forceRefresh) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && $this->isUsablePayload($cached)) {
                return $cached;
            }
        }

        $orderedApis = $this->orderedApisForId($id);

        foreach ($orderedApis as $api) {
            try {
                $hit = $this->tryApi($api, $title, $artist, $id);
                if (! $hit) {
                    continue;
                }

                if (($hit['mode'] ?? '') === 'youtube' && ! empty($hit['youtube_id'])) {
                    $payload = $this->buildPayload($hit, $title, $artist);
                    Cache::put($cacheKey, $payload, $this->cacheTtl);

                    return $payload;
                }

                $url = (string) ($hit['url'] ?? $hit['audio_url'] ?? '');
                if ($url === '' || ! str_starts_with($url, 'http')) {
                    continue;
                }

                if ($this->testAudioUrl($url)) {
                    $hit['url'] = $url;
                    $payload = $this->buildPayload($hit, $title, $artist);
                    Cache::put($cacheKey, $payload, $this->cacheTtl);

                    return $payload;
                }

                Log::debug('Fallback URL failed HEAD check', ['api' => $api, 'url' => $url]);
            } catch (\Throwable $e) {
                Log::debug('Fallback API error', ['api' => $api, 'error' => $e->getMessage()]);
            }
        }

        $yt = $this->tryYoutubeEmbed($title, $artist, $id, allowSearch: true);
        if ($yt) {
            $payload = $this->buildPayload($yt, $title, $artist);
            Cache::put($cacheKey, $payload, $this->cacheTtl);

            return $payload;
        }

        return [
            'mode' => 'audio',
            'audio_url' => $id ? $this->music->playerUrl($id) : '',
            'song' => $this->baseSong($title, $artist, $id),
            'source' => 'none',
        ];
    }

    public function warm(string $title, string $artist, ?string $id = null): void
    {
        $this->resolvePlayback($title, $artist, $id);
    }

    public function invalidate(string $title, string $artist, ?string $id = null): void
    {
        $query = trim("{$artist} {$title}");
        Cache::forget('bmusic.fallback.v1.'.md5(mb_strtolower($query.'|'.($id ?? ''))));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function tryApi(string $api, string $title, string $artist, ?string $id): ?array
    {
        return match ($api) {
            'musicapi' => $this->tryMusicApi($title, $artist, $id),
            'yutify' => $this->tryYutify($title, $artist, $id),
            'spotify_rapid' => $this->trySpotifyRapid($title, $artist, $id),
            'youtube_embed' => $this->tryYoutubeEmbed($title, $artist, $id, allowSearch: true),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function tryMusicApi(string $title, string $artist, ?string $id): ?array
    {
        if (! $this->musicApi->isEnabled()) {
            return null;
        }

        $apiId = $id ? $this->musicApi->parseId($id) : null;
        if ($apiId) {
            $url = $this->musicApi->audioUrl($apiId);
            $song = $this->musicApi->songFromApiId($apiId);

            if ($url && $song) {
                return [
                    'mode' => 'direct',
                    'url' => $url,
                    'id' => self::PREFIX_MUSICAPI.$apiId,
                    'title' => $song['title'] ?? $title,
                    'artist' => $song['artist'] ?? $artist,
                    'image_url' => $song['image_url'] ?? null,
                    'duration' => $song['duration'] ?? 0,
                    'source' => 'musicapi',
                ];
            }
        }

        $query = trim("{$artist} {$title}");
        $song = $this->musicApi->resolveQuery($query);
        if (! $song || empty($song['audio_url'])) {
            return null;
        }

        return [
            'mode' => 'direct',
            'url' => (string) $song['audio_url'],
            'id' => (string) ($song['id'] ?? ''),
            'title' => (string) ($song['title'] ?? $title),
            'artist' => (string) ($song['artist'] ?? $artist),
            'image_url' => $song['image_url'] ?? null,
            'duration' => (int) ($song['duration'] ?? 0),
            'source' => 'musicapi',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function tryYutify(string $title, string $artist, ?string $id): ?array
    {
        if (! config('music.yutify.enabled', true)) {
            return null;
        }

        $base = rtrim((string) config('music.yutify.base_url', 'https://yutify.koyeb.app'), '/');
        $trackId = $id ? $this->parsePrefixedId($id, self::PREFIX_YUTIFY) : null;

        if (! $trackId) {
            $q = trim("{$artist} {$title}");
            $search = $this->http()->get("{$base}/search", ['q' => $q]);
            if (! $search->successful()) {
                return null;
            }

            $data = $search->json();
            $items = $this->extractList($data);
            $first = $items[0] ?? null;
            if (! is_array($first)) {
                return null;
            }

            $trackId = (string) ($first['id'] ?? $first['videoId'] ?? $first['video_id'] ?? '');
            $title = (string) ($first['title'] ?? $first['name'] ?? $title);
            $artist = (string) ($first['artist'] ?? $first['channel'] ?? $first['uploader'] ?? $artist);
        }

        if ($trackId === '') {
            return null;
        }

        $stream = $this->http()->get("{$base}/stream", ['id' => $trackId]);
        if (! $stream->successful()) {
            return null;
        }

        $body = $stream->json();
        $url = is_array($body)
            ? ($body['url'] ?? $body['audio_url'] ?? $body['stream_url'] ?? $body['link'] ?? null)
            : null;

        if (! is_string($url) || ! str_starts_with($url, 'http')) {
            return null;
        }

        return [
            'mode' => 'direct',
            'url' => $url,
            'id' => self::PREFIX_YUTIFY.$trackId,
            'title' => $title,
            'artist' => $artist,
            'image_url' => is_array($body) ? ($body['thumbnail'] ?? $body['image'] ?? null) : null,
            'duration' => is_array($body) ? (int) ($body['duration'] ?? 0) : 0,
            'source' => 'yutify',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function trySpotifyRapid(string $title, string $artist, ?string $id): ?array
    {
        $key = trim((string) config('music.spotify_rapidapi.key', ''));
        if ($key === '' || ! config('music.spotify_rapidapi.enabled', true)) {
            return null;
        }

        $host = (string) config('music.spotify_rapidapi.host', 'spotify81.p.rapidapi.com');
        $trackId = $id ? $this->parsePrefixedId($id, self::PREFIX_SPOTIFY) : null;
        $preview = null;
        $meta = ['title' => $title, 'artist' => $artist, 'image_url' => null, 'duration' => 0];

        if ($trackId) {
            $detail = $this->http()
                ->withHeaders($this->rapidHeaders($host, $key))
                ->get('https://'.$host.'/tracks', ['ids' => $trackId]);

            if ($detail->successful()) {
                $tracks = $detail->json('tracks') ?? [];
                $track = is_array($tracks[0] ?? null) ? $tracks[0] : $detail->json();
                $preview = $track['preview_url'] ?? null;
                $meta['title'] = (string) ($track['name'] ?? $title);
                $meta['artist'] = (string) ($track['artists'][0]['name'] ?? $artist);
                $meta['image_url'] = $track['album']['images'][0]['url'] ?? null;
                $meta['duration'] = (int) (($track['duration_ms'] ?? 0) / 1000);
            }
        }

        if (! $preview) {
            $q = trim("{$artist} {$title}");
            $search = $this->http()
                ->withHeaders($this->rapidHeaders($host, $key))
                ->get('https://'.$host.'/search', [
                    'q' => $q,
                    'type' => 'tracks',
                    'limit' => 5,
                ]);

            if (! $search->successful()) {
                return null;
            }

            $json = $search->json();
            $items = [];
            if (is_array($json)) {
                $items = $json['tracks']['items']
                    ?? $json['tracks.items']
                    ?? $json['data']['tracks']['items']
                    ?? [];
            }

            if (! is_array($items)) {
                $items = $this->extractList($search->json());
            }

            foreach ($items as $track) {
                if (! is_array($track)) {
                    continue;
                }
                $preview = $track['preview_url'] ?? $track['previewUrl'] ?? null;
                $trackId = (string) ($track['id'] ?? '');
                if ($preview && $trackId !== '') {
                    $meta['title'] = (string) ($track['name'] ?? $title);
                    $meta['artist'] = (string) ($track['artists'][0]['name'] ?? $artist);
                    $meta['image_url'] = $track['album']['images'][0]['url'] ?? null;
                    $meta['duration'] = (int) (($track['duration_ms'] ?? 0) / 1000);
                    break;
                }
            }
        }

        if (! is_string($preview) || ! str_starts_with($preview, 'http')) {
            return null;
        }

        return [
            'mode' => 'direct',
            'url' => $preview,
            'id' => $trackId ? self::PREFIX_SPOTIFY.$trackId : self::PREFIX_SPOTIFY.md5($preview),
            'title' => $meta['title'],
            'artist' => $meta['artist'],
            'image_url' => $meta['image_url'],
            'duration' => $meta['duration'],
            'source' => 'spotify_rapid',
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function tryYoutubeEmbed(string $title, string $artist, ?string $id, bool $allowSearch = false): ?array
    {
        $videoId = null;

        if ($id) {
            if (preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
                $videoId = $m[1];
            } elseif (preg_match('/^[a-zA-Z0-9_-]{11}$/', $id)) {
                $videoId = $id;
            } else {
                $videoId = $this->music->youtubeIdForFast($id, $title, $artist);
            }
        }

        if (! $videoId && $allowSearch) {
            $videoId = $this->music->youtubeIdForFast($id ?? '', $title, $artist)
                ?? $this->music->resolveYoutubeVideoId($artist, $title);
        }

        if (! $videoId || strlen($videoId) !== 11) {
            return null;
        }

        return [
            'mode' => 'youtube',
            'youtube_id' => $videoId,
            'id' => self::PREFIX_YOUTUBE.$videoId,
            'title' => $title,
            'artist' => $artist,
            'source' => 'youtube_embed',
        ];
    }

    public function testAudioUrl(string $url): bool
    {
        if (! str_starts_with($url, 'http')) {
            return false;
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->connectTimeout(2)
                ->timeout(4)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Range' => 'bytes=0-1024',
                ])
                ->send('GET', $url);

            $status = $response->status();
            if ($status >= 200 && $status < 400) {
                $type = strtolower($response->header('Content-Type') ?? '');
                if ($type === '' || str_contains($type, 'audio') || str_contains($type, 'octet-stream') || str_contains($type, 'mpeg')) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            Log::debug('testAudioUrl failed', ['url' => $url, 'error' => $e->getMessage()]);
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $hit
     * @return array<string, mixed>
     */
    protected function buildPayload(array $hit, string $title, string $artist): array
    {
        $song = $this->baseSong(
            (string) ($hit['title'] ?? $title),
            (string) ($hit['artist'] ?? $artist),
            (string) ($hit['id'] ?? '')
        );

        if (! empty($hit['image_url'])) {
            $song['image_url'] = $hit['image_url'];
        }
        if (! empty($hit['duration'])) {
            $song['duration'] = (int) $hit['duration'];
        }
        if (! empty($hit['url'])) {
            $song['audio_url'] = $hit['url'];
            $song['stream_url'] = $hit['url'];
            $song['media_url'] = $hit['url'];
        }

        $mode = (string) ($hit['mode'] ?? 'direct');

        $payload = [
            'mode' => $mode,
            'source' => $hit['source'] ?? 'unknown',
            'song' => $song,
        ];

        if ($mode === 'youtube') {
            $payload['youtube_id'] = $hit['youtube_id'] ?? null;
        } else {
            $payload['audio_url'] = $hit['url'] ?? $hit['audio_url'] ?? null;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseSong(string $title, string $artist, ?string $id): array
    {
        return [
            'id' => $id ?: 'bm|'.md5(mb_strtolower("{$artist}|{$title}")),
            'title' => $title !== '' ? $title : 'Track',
            'artist' => $artist !== '' ? $artist : 'Artist',
            'album' => 'BMusic',
            'image_url' => null,
            'duration' => 0,
            'duration_formatted' => '—',
        ];
    }

    /** @param  array<string, mixed>  $payload */
    protected function isUsablePayload(array $payload): bool
    {
        if (($payload['mode'] ?? '') === 'youtube' && ! empty($payload['youtube_id'])) {
            return true;
        }

        $url = $payload['audio_url'] ?? $payload['song']['audio_url'] ?? null;

        return is_string($url) && str_starts_with($url, 'http');
    }

    /** @return list<string> */
    protected function orderedApisForId(?string $id): array
    {
        if (! $id) {
            return $this->apis;
        }

        $preferred = match (true) {
            str_starts_with($id, self::PREFIX_YUTIFY) => 'yutify',
            str_starts_with($id, self::PREFIX_SPOTIFY) => 'spotify_rapid',
            str_starts_with($id, self::PREFIX_MUSICAPI) => 'musicapi',
            str_starts_with($id, 'yt|'), str_starts_with($id, 'pi|') => 'youtube_embed',
            default => null,
        };

        if (! $preferred) {
            return $this->apis;
        }

        $list = array_values(array_unique(array_merge([$preferred], $this->apis)));

        return $list;
    }

    protected function parsePrefixedId(string $id, string $prefix): ?string
    {
        if (! str_starts_with($id, $prefix)) {
            return null;
        }

        $raw = substr($id, strlen($prefix));

        return $raw !== '' ? $raw : null;
    }

    /**
     * @return list<mixed>
     */
    protected function extractList(mixed $data): array
    {
        if (! is_array($data)) {
            return [];
        }

        foreach (['results', 'data', 'items', 'tracks', 'songs', 'videos'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return array_values($data[$key]);
            }
        }

        if (array_is_list($data)) {
            return $data;
        }

        return [];
    }

    /** @return array<string, string> */
    protected function rapidHeaders(string $host, string $key): array
    {
        return [
            'X-RapidAPI-Key' => $key,
            'X-RapidAPI-Host' => $host,
        ];
    }

    protected function http()
    {
        return Http::connectTimeout(2)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'BMusic/1.0 Laravel']);
    }
}
