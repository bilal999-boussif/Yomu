<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HiAnimeService
{
    /** @var list<string> */
    protected array $bases;

    public function __construct()
    {
        $this->bases = config('yomu.hianime_api_urls', ['https://aniwatch-api-14-five.vercel.app']);
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, embed_url: ?string, provider: string}|null
     */
    public function streamForTitle(string $title, int $episodeNumber, ?string $englishTitle = null): ?array
    {
        $title = trim($title);
        if ($title === '') {
            return null;
        }

        $cacheKey = 'hianime_stream_'.md5(strtolower("{$title}|{$englishTitle}_{$episodeNumber}"));

        return Cache::remember($cacheKey, 1800, function () use ($title, $englishTitle, $episodeNumber) {
            try {
                foreach ($this->titleSearchVariants($title, $englishTitle) as $variant) {
                    $slug = $this->findAnimeSlug($variant);
                    if ($slug === null) {
                        continue;
                    }

                    $stream = $this->streamForSlug($slug, $episodeNumber);
                    if ($stream !== null) {
                        return $stream;
                    }
                }
            } catch (\Throwable $e) {
                Log::debug('HiAnime stream lookup failed', [
                    'title' => $title,
                    'episode' => $episodeNumber,
                    'error' => $e->getMessage(),
                ]);
            }

            return null;
        });
    }

    /** @return list<string> */
    protected function titleSearchVariants(string $title, ?string $englishTitle = null): array
    {
        $title = trim($title);
        $variants = [];

        foreach (array_filter([$englishTitle, $title]) as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '' && ! in_array($candidate, $variants, true)) {
                $variants[] = $candidate;
            }
        }

        $clean = preg_replace('/\s*:\s*/', ' ', $title) ?? $title;
        $clean = preg_replace('/\s*movie\s*/i', ' ', $clean) ?? $clean;
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);

        foreach ([$clean, str_replace(' - ', ' ', $clean)] as $candidate) {
            if ($candidate !== '' && ! in_array($candidate, $variants, true)) {
                $variants[] = $candidate;
            }
        }

        if (str_contains($title, ':')) {
            $afterColon = trim((string) preg_replace('/^[^:]+:\s*/', '', $title));
            if ($afterColon !== '' && ! in_array($afterColon, $variants, true)) {
                $variants[] = $afterColon;
            }
        }

        if (preg_match('/dragon\s+ball/i', $title) && preg_match('/bardock/i', (string) $englishTitle)) {
            $variants[] = 'Dragon Ball Z Bardock The Father of Goku';
            $variants[] = 'Dragon Ball Z: Bardock - The Father of Goku';
        }

        if (preg_match('/chainsaw\s+man/i', $title)) {
            $variants[] = 'Chainsaw Man Reze';
            $variants[] = 'Chainsaw Man Movie Reze';
        }

        return $variants;
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, embed_url: ?string, provider: string}|null
     */
    public function streamForSlug(string $slug, int $episodeNumber): ?array
    {
        $episodes = $this->episodes($slug);
        if ($episodes === []) {
            return null;
        }

        $episode = $this->pickEpisode($episodes, $episodeNumber);
        if ($episode === null) {
            return null;
        }

        $epId = $episode['episodeId'] ?? $episode['id'] ?? null;
        if (! is_string($epId) || $epId === '') {
            return null;
        }

        $sources = $this->episodeSources($epId);
        if ($sources !== null) {
            return $sources;
        }

        $embedId = $episode['embedId'] ?? $epId;
        if (is_numeric($embedId)) {
            return [
                'stream_url' => null,
                'is_m3u8' => false,
                'embed_url' => "https://cdn.4animo.xyz/api/embed/hd-1/{$embedId}/sub?k=1&autoPlay=1",
                'provider' => '4animo',
            ];
        }

        return null;
    }

    protected function findAnimeSlug(string $title): ?string
    {
        foreach ($this->bases as $base) {
            foreach ($this->searchPaths($title) as $path) {
                $response = $this->request($base.$path);
                if ($response === null || ! $response->successful()) {
                    continue;
                }
                $animes = $response->json('data.animes') ?? $response->json('data') ?? [];
                if (! is_array($animes) || $animes === []) {
                    continue;
                }
                $first = $animes[0] ?? null;
                if (is_array($first) && ! empty($first['id'])) {
                    return (string) $first['id'];
                }
            }
        }

        return null;
    }

    /** @return list<string> */
    protected function searchPaths(string $title): array
    {
        $q = rawurlencode($title);

        return [
            "/api/v2/hianime/search?q={$q}",
            "/api/v2/hianime/search?keyword={$q}",
            "/api/v2/search?keyword={$q}",
        ];
    }

    /** @return list<array<string, mixed>> */
    protected function episodes(string $slug): array
    {
        foreach ($this->bases as $base) {
            foreach ([
                "/api/v2/hianime/anime/{$slug}",
                "/api/v2/anime/{$slug}",
                "/api/v2/episodes/{$slug}",
            ] as $path) {
                $response = $this->request($base.$path);
                if ($response === null || ! $response->successful()) {
                    continue;
                }
                $eps = $response->json('data.episodes') ?? $response->json('episodes') ?? [];
                if (is_array($eps) && $eps !== []) {
                    return $eps;
                }
            }
        }

        return [];
    }

    /** @param  list<array<string, mixed>>  $episodes */
    protected function pickEpisode(array $episodes, int $number): ?array
    {
        foreach ($episodes as $ep) {
            if (! is_array($ep)) {
                continue;
            }
            $n = (int) ($ep['number'] ?? $ep['episodeNumber'] ?? $ep['episode'] ?? 0);
            if ($n === $number) {
                return $ep;
            }
        }

        $index = $number - 1;

        return isset($episodes[$index]) && is_array($episodes[$index]) ? $episodes[$index] : null;
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, embed_url: ?string, provider: string}|null
     */
    protected function episodeSources(string $episodeId): ?array
    {
        foreach ($this->bases as $base) {
            $servers = $this->request($base.'/api/v2/hianime/episode/servers', [
                'animeEpisodeId' => $episodeId,
            ]);

            if ($servers === null || ! $servers->successful()) {
                continue;
            }

            $sub = $servers->json('data.sub.0.serverId') ?? $servers->json('data.0.serverId');
            if (! is_string($sub) || $sub === '') {
                continue;
            }

            $sources = $this->request($base.'/api/v2/hianime/episode/sources', [
                'animeEpisodeId' => $episodeId,
                'server' => $sub,
                'category' => 'sub',
            ]);

            if ($sources !== null && $sources->successful()) {
                $mapped = $this->mapSources($sources->json(), 'hianime');
                if ($mapped !== null) {
                    return $mapped;
                }
            }
        }

        return null;
    }

    /** @return array{stream_url: ?string, is_m3u8: bool, embed_url: ?string, provider: string}|null */
    protected function mapSources(?array $payload, string $provider): ?array
    {
        if (! is_array($payload)) {
            return null;
        }

        $sources = $payload['data']['sources'] ?? $payload['sources'] ?? [];
        if (! is_array($sources)) {
            return null;
        }

        $mp4 = null;
        $m3u8 = null;
        foreach ($sources as $source) {
            if (! is_array($source)) {
                continue;
            }
            $url = $source['url'] ?? $source['file'] ?? null;
            if (! is_string($url) || $url === '') {
                continue;
            }
            if (str_contains($url, '.m3u8')) {
                $m3u8 ??= $url;
            } else {
                $mp4 ??= $url;
            }
        }

        $streamUrl = $mp4 ?? $m3u8;
        if ($streamUrl === null) {
            return null;
        }

        return [
            'stream_url' => $streamUrl,
            'is_m3u8' => $mp4 === null,
            'embed_url' => null,
            'provider' => $provider,
        ];
    }

    /** @param  array<string, scalar|null>  $query */
    protected function request(string $url, array $query = []): ?Response
    {
        try {
            $pending = $this->http();
            $response = $query === [] ? $pending->get($url) : $pending->get($url, $query);

            return $response;
        } catch (\Throwable $e) {
            Log::debug('HiAnime API request failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    protected function http()
    {
        $verify = app()->environment('local') ? false : (is_file($cacert = base_path('cacert.pem')) ? $cacert : true);

        return Http::timeout((int) config('yomu.hianime_timeout', 8))
            ->connectTimeout((int) config('yomu.api_connect_timeout', 3))
            ->withOptions(['verify' => $verify])
            ->withHeaders(['User-Agent' => 'Yomu/1.0'])
            ->throw(false)
            ->retry(0, 0, throw: false);
    }
}
