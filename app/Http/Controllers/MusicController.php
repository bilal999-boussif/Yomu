<?php

namespace App\Http\Controllers;

use App\Models\RecentlyPlayedSong;
use App\Services\MusicApiService;
use App\Services\MusicFallbackService;
use App\Services\MusicService;
use GuzzleHttp\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MusicController extends Controller
{
    public function __construct(
        protected MusicService $music,
        protected MusicApiService $musicApi,
        protected MusicFallbackService $fallback,
    ) {}

    /** Dropdown / quick search — MusicAPI first. */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->get('q', ''));

        if (strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $cacheKey = 'music.search.v3.'.md5(strtolower($query));
        $ttl = (int) config('music.cache_search', 3600);

        $payload = Cache::remember($cacheKey, $ttl, fn () => $this->buildSearchResultsPayload($query));

        return response()
            ->json($payload)
            ->header('Cache-Control', 'private, max-age=300');
    }

    /** @return array{results: list<array<string, mixed>>} */
    protected function buildSearchResultsPayload(string $query): array
    {
        $index = $this->music->buildSearchIndex($query);
        $songs = $index['songs'];

        $results = array_map(fn ($song) => [
            'type' => 'song',
            'id' => $song['id'],
            'title' => $song['title'],
            'subtitle' => $song['artist'],
            'image_url' => $this->music->imageUrlForSong($song),
            'song' => $song,
        ], array_slice($songs, 0, 12));

        $artists = [];
        foreach (array_slice($index['artists'], 0, 20) as $artist) {
            $name = (string) ($artist['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $artists[] = [
                'type' => 'artist',
                'id' => 'ar|'.urlencode($name),
                'title' => $name,
                'subtitle' => 'Artist',
                'image_url' => $artist['image_url'] ?? null,
                'url' => route('artist.show', ['slug' => urlencode($name)]),
            ];
        }

        $albums = [];
        foreach (array_slice($index['albums'], 0, 6) as $album) {
            $albums[] = [
                'type' => 'album',
                'id' => 'al|'.urlencode((string) ($album['name'] ?? 'Album')),
                'title' => (string) ($album['name'] ?? 'Album'),
                'subtitle' => ((string) ($album['artist'] ?? 'Various')).' · Album',
                'image_url' => $album['image_url'] ?? null,
            ];
        }

        $userPlaylists = auth()->check()
            ? auth()->user()->playlists()
                ->where('name', 'like', "%{$query}%")
                ->limit(3)
                ->get()
                ->map(fn ($pl) => [
                    'type' => 'playlist',
                    'id' => (string) $pl->id,
                    'title' => $pl->name,
                    'subtitle' => 'Playlist · Your library',
                    'image_url' => $pl->cover_url ?? ($songs[0]['image_url'] ?? null),
                    'url' => route('playlists.show', $pl),
                ])
            : collect();

        return [
            'results' => array_merge($artists, $results, $albums, $userPlaylists->all()),
        ];
    }

    /** Warm MusicAPI + stream caches on hover. */
    public function prefetch(Request $request, string $id): JsonResponse
    {
        $decoded = urldecode($id);
        $title = $request->query('title');
        $artist = $request->query('artist');

        $titleStr = is_string($title) ? $title : '';
        $artistStr = is_string($artist) ? $artist : '';

        $this->fallback->warm($titleStr ?: 'Track', $artistStr ?: 'Artist', $decoded);

        return response()->json(['ok' => true]);
    }

    /** Playback — multi-API fallback chain (MusicAPI → Yutify → Spotify → YouTube). */
    public function playback(Request $request, string $id): JsonResponse
    {
        $decoded = urldecode($id);
        $title = $request->query('title') ? (string) $request->query('title') : 'Track';
        $artist = $request->query('artist') ? (string) $request->query('artist') : 'Artist';
        $forceRefresh = $request->boolean('force_refresh');

        if ($forceRefresh) {
            $this->fallback->invalidate($title, $artist, $decoded);
        }

        $payload = $this->fallback->resolvePlayback($title, $artist, $decoded, $forceRefresh);

        return response()
            ->json($payload)
            ->header('Cache-Control', 'private, max-age=300');
    }

    public function show(string $id): JsonResponse
    {
        $decoded = urldecode($id);
        $apiId = $this->musicApi->parseId($decoded);

        if ($apiId) {
            $song = $this->musicApi->songFromApiId($apiId);
            if ($song) {
                return response()->json(['song' => $song]);
            }
        }

        $song = $this->music->getSong($decoded);
        if (! $song) {
            return response()->json(['message' => 'Song not found'], 404);
        }

        return response()->json(['song' => $song]);
    }

    public function streamUrl(string $id): JsonResponse
    {
        $decoded = urldecode($id);
        $apiId = $this->musicApi->parseId($decoded);

        if ($apiId) {
            $url = $this->musicApi->audioUrl($apiId);
            if ($url) {
                return response()->json(['url' => $url, 'upstream' => $url]);
            }
        }

        $upstream = $this->music->resolveStreamUrl($decoded);
        if (! $upstream) {
            return response()->json(['message' => 'Stream unavailable'], 404);
        }

        return response()->json([
            'url' => $this->music->playerUrl($decoded),
            'upstream' => $upstream,
        ]);
    }

    /**
     * Audio endpoint — MusicAPI redirects directly; legacy sources proxied.
     */
    public function play(Request $request, string $id): StreamedResponse|JsonResponse|Response|RedirectResponse
    {
        $decoded = urldecode($id);
        $apiId = $this->musicApi->parseId($decoded);

        $title = (string) $request->get('title', 'Track');
        $artist = (string) $request->get('artist', 'Artist');
        $info = $this->fallback->resolvePlayback($title, $artist, $decoded, $request->boolean('force_refresh'));

        if (($info['mode'] ?? '') === 'direct' && ! empty($info['audio_url'])) {
            return redirect()->away((string) $info['audio_url']);
        }

        if (($info['mode'] ?? '') === 'youtube' && ! empty($info['youtube_id'])) {
            return response()->json([
                'message' => 'Use YouTube player',
                'youtube_id' => $info['youtube_id'],
            ], 409);
        }

        if ($request->filled('title')) {
            $this->music->rememberSongMeta($decoded, [
                'title' => (string) $request->get('title'),
                'artist' => (string) $request->get('artist', ''),
            ]);
        }

        $catalogDirect = $this->music->catalogUpstreamUrl($decoded)
            ?? $this->music->catalogStreamForMeta(
                (string) $request->get('title'),
                (string) $request->get('artist')
            );

        if ($catalogDirect && str_starts_with($catalogDirect, 'http')) {
            return redirect()->away($catalogDirect);
        }

        $candidates = $this->music->streamCandidates($decoded);

        if (empty($candidates)) {
            $fallback = config('music.fallback_stream_urls.0');
            if (is_string($fallback) && str_starts_with($fallback, 'http')) {
                return redirect()->away($fallback);
            }

            return response()->json(['message' => 'Stream unavailable'], 404);
        }

        $skip = max(0, (int) $request->query('skip', 0));
        $candidates = array_slice($candidates, $skip, 3);

        $first = $candidates[0] ?? '';
        if (str_starts_with($first, 'http') && $this->music->isLikelyDirectAudioUrl($first)) {
            return redirect()->away($first);
        }

        $client = new Client([
            'verify' => false,
            'http_errors' => false,
            'allow_redirects' => ['max' => 5, 'track_redirects' => false],
            'timeout' => 8,
            'connect_timeout' => 4,
            'read_timeout' => 8,
        ]);

        foreach ($candidates as $upstream) {
            try {
                $guzzleResponse = $client->request('GET', $upstream, [
                    'headers' => $this->upstreamHeadersForUrl($upstream, $request->header('Range')),
                    'stream' => true,
                ]);

                $statusCode = $guzzleResponse->getStatusCode();
                if ($statusCode < 200 || $statusCode >= 400) {
                    continue;
                }

                $contentType = strtolower(trim($guzzleResponse->getHeaderLine('Content-Type') ?: 'application/octet-stream'));
                if (str_contains($contentType, 'text/html') || str_contains($contentType, 'application/json')) {
                    continue;
                }

                $body = $guzzleResponse->getBody();

                return response()->stream(
                    function () use ($body) {
                        while (! $body->eof()) {
                            echo $body->read(65536);
                            if (connection_aborted()) {
                                break;
                            }
                            flush();
                        }
                    },
                    $statusCode === 206 ? 206 : 200,
                    [
                        'Content-Type' => $contentType,
                        'Accept-Ranges' => 'bytes',
                        'Cache-Control' => 'private, max-age=300',
                    ]
                );
            } catch (\Throwable $e) {
                Log::debug('Play proxy failed', ['url' => $upstream, 'error' => $e->getMessage()]);
            }
        }

        return response()->json(['message' => 'Playback failed — try another track'], 502);
    }

    public function stream(string $id): RedirectResponse|JsonResponse
    {
        $decoded = urldecode($id);
        $apiId = $this->musicApi->parseId($decoded);

        if ($apiId) {
            $url = $this->musicApi->audioUrl($apiId);
            if ($url) {
                return redirect()->away($url);
            }
        }

        $url = $this->music->resolveStreamUrl($decoded);
        if (! $url) {
            return response()->json(['message' => 'Stream unavailable'], 404);
        }

        return redirect()->away($url);
    }

    /** Record play in database (last 5 per user returned from recent()). */
    public function recordPlay(Request $request): JsonResponse
    {
        $data = $request->validate([
            'song_id' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'artist' => ['required', 'string', 'max:255'],
            'image_url' => ['nullable', 'string', 'max:2048'],
            'duration' => ['nullable', 'integer', 'min:0'],
        ]);

        RecentlyPlayedSong::query()->create([
            'user_id' => auth()->id(),
            'song_id' => $data['song_id'],
            'title' => $data['title'],
            'artist' => $data['artist'],
            'image_url' => $data['image_url'] ?? null,
            'duration' => (int) ($data['duration'] ?? 0),
            'played_at' => now(),
        ]);

        RecentlyPlayedSong::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('played_at')
            ->skip(50)
            ->take(100)
            ->delete();

        return response()->json(['ok' => true]);
    }

    public function recent(): JsonResponse
    {
        $rows = RecentlyPlayedSong::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('played_at')
            ->limit(5)
            ->get();

        $songs = $rows->map(fn ($row) => [
            'id' => $row->song_id,
            'title' => $row->title,
            'artist' => $row->artist,
            'image_url' => $row->image_url,
            'duration' => $row->duration,
            'duration_formatted' => $row->duration > 0
                ? sprintf('%d:%02d', intdiv($row->duration, 60), $row->duration % 60)
                : '—',
        ])->all();

        return response()->json(['songs' => $songs]);
    }

    public function lyrics(Request $request): JsonResponse
    {
        $title = trim((string) $request->query('title', ''));
        $artist = trim((string) $request->query('artist', ''));

        if ($title === '') {
            return response()->json(['lyrics' => null]);
        }

        $cacheKey = 'bm_lyrics:'.md5(mb_strtolower($title).'|'.mb_strtolower($artist));

        $lyrics = Cache::remember($cacheKey, now()->addDays(30), function () use ($title, $artist) {
            try {
                $response = Http::connectTimeout(2)
                    ->timeout(4)
                    ->get('https://lrclib.net/api/get', [
                        'track_name' => $title,
                        'artist_name' => $artist,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $text = $data['plainLyrics'] ?? $data['syncedLyrics'] ?? null;

                    return is_string($text) && trim($text) !== '' ? trim($text) : '__none__';
                }
            } catch (\Throwable $e) {
                Log::debug('Lyrics fetch failed', ['title' => $title, 'error' => $e->getMessage()]);
            }

            return '__none__';
        });

        if ($lyrics === '__none__') {
            return response()->json(['lyrics' => null]);
        }

        return response()->json(['lyrics' => $lyrics]);
    }

    /** @return array<string, string> */
    protected function upstreamHeadersForUrl(string $url, ?string $range = null): array
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

        $referer = match (true) {
            str_contains($host, 'saavn') || str_contains($host, 'jiosaavn') => 'https://www.jiosaavn.com/',
            str_contains($host, 'audius') => 'https://audius.co/',
            str_contains($host, 'deezer') => 'https://www.deezer.com/',
            default => 'https://www.youtube.com/',
        };

        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'Accept' => '*/*',
            'Referer' => $referer,
        ];

        if ($range) {
            $headers['Range'] = $range;
        }

        return $headers;
    }
}
