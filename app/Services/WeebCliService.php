<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class WeebCliService
{
    protected string $baseUrl;

    protected string $provider;

    protected string $binary;

    public function __construct()
    {
        $this->baseUrl = config('yomu.weeb_cli_url', 'http://127.0.0.1:8080');
        $this->provider = config('yomu.weeb_cli_provider', 'hianime');
        $this->binary = config('yomu.weeb_cli_binary', 'weeb-cli');
    }

    public function isAvailable(): bool
    {
        return $this->restHealth();
    }

    public function canAttemptStreams(): bool
    {
        return $this->restHealth() || $this->cliAvailable();
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        return Cache::remember('weeb_search_'.md5(strtolower($query)), 3600, function () use ($query) {
            $rest = $this->restSearch($query);
            if ($rest !== []) {
                return $rest;
            }

            return $this->cliSearch($query);
        });
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    public function streamForTitle(string $title, int $episodeNumber, int $season = 1): ?array
    {
        if ($this->restHealth()) {
            $results = $this->search($title);
            if ($results !== []) {
                $animeId = (string) ($results[0]['id'] ?? '');
                if ($animeId !== '') {
                    $stream = $this->streamForAnime($animeId, $episodeNumber, $season);
                    if ($stream !== null) {
                        return $stream;
                    }
                }
            }
        }

        $python = $this->pythonStream($title, $episodeNumber);
        if ($python !== null) {
            return $python;
        }

        $results = $this->search($title);
        if ($results === []) {
            return null;
        }

        $animeId = (string) ($results[0]['id'] ?? '');
        if ($animeId === '') {
            return null;
        }

        return $this->streamForAnime($animeId, $episodeNumber, $season);
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    public function streamForAnime(string $animeId, int $episodeNumber, int $season = 1): ?array
    {
        $cacheKey = "weeb_stream_{$animeId}_{$season}_{$episodeNumber}_{$this->provider}";

        return Cache::remember($cacheKey, 1800, function () use ($animeId, $episodeNumber, $season) {
            $rest = $this->restStreams($animeId, $episodeNumber, $season);
            if ($rest !== null) {
                return $rest;
            }

            return $this->cliStreams($animeId, $episodeNumber, $season);
        });
    }

    protected function restHealth(): bool
    {
        try {
            $response = Http::timeout(2)
                ->withOptions(['verify' => false])
                ->get("{$this->baseUrl}/health");

            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    protected function cliAvailable(): bool
    {
        return $this->resolveCliInvoker() !== null || $this->findPython() !== null;
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    protected function pythonStream(string $title, int $episodeNumber): ?array
    {
        $python = $this->findPython();
        $script = base_path('scripts/weeb_stream.py');
        if ($python === null || ! is_file($script)) {
            return null;
        }

        try {
            $result = Process::timeout(120)->run([
                $python,
                $script,
                'stream',
                $title,
                (string) $episodeNumber,
                $this->provider,
            ]);

            if (! $result->successful()) {
                Log::debug('Weeb-CLI python bridge failed', ['output' => $result->errorOutput()]);

                return null;
            }

            $decoded = json_decode(trim($result->output()), true);
            if (! is_array($decoded) || empty($decoded['stream_url'])) {
                return null;
            }

            return [
                'stream_url' => $decoded['stream_url'],
                'is_m3u8' => (bool) ($decoded['is_m3u8'] ?? false),
                'headers' => is_array($decoded['headers'] ?? null) ? $decoded['headers'] : [],
                'provider' => 'weeb-cli',
            ];
        } catch (\Throwable $e) {
            Log::debug('Weeb-CLI python bridge error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    protected function findPython(): ?string
    {
        foreach (['py', 'python', 'python3'] as $candidate) {
            try {
                $result = Process::timeout(5)->run([$candidate, '--version']);
                if ($result->successful()) {
                    return $candidate;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return null;
    }

    /** @return list<string>|null */
    protected function resolveCliInvoker(): ?array
    {
        if ($this->binary !== '' && $this->binary !== 'weeb-cli') {
            return $this->commandExists([$this->binary]) ? [$this->binary] : null;
        }

        $python = $this->findPython();
        if ($python !== null) {
            $script = $this->weebCliExecutable($python);
            if ($script !== null && is_file($script)) {
                return [$script];
            }
        }

        foreach (['weeb-cli', 'weeb'] as $name) {
            if ($this->commandExists([$name])) {
                return [$name];
            }
        }

        return null;
    }

    protected function weebCliExecutable(string $python): ?string
    {
        try {
            $result = Process::timeout(8)->run([
                $python,
                '-c',
                'import sys, os; print(os.path.join(os.path.dirname(sys.executable), "Scripts", "weeb-cli.exe"))',
            ]);
            if (! $result->successful()) {
                return null;
            }
            $path = trim($result->output());

            return $path !== '' && is_file($path) ? $path : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param  list<string>  $command */
    protected function commandExists(array $command): bool
    {
        try {
            return Process::timeout(8)->run(array_merge($command, ['--version']))->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return list<array<string, mixed>> */
    protected function restSearch(string $query): array
    {
        try {
            $timeout = (int) config('yomu.weeb_cli_timeout', 5);

            $response = Http::timeout($timeout)
                ->connectTimeout((int) config('yomu.api_connect_timeout', 3))
                ->withOptions(['verify' => false])
                ->get("{$this->baseUrl}/api/search", [
                    'q' => $query,
                    'provider' => $this->provider,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $data = $response->json();
            if (is_array($data) && isset($data[0])) {
                return $this->normalizeSearchResults($data);
            }

            $results = $data['results'] ?? $data['data'] ?? [];

            return is_array($results) ? $this->normalizeSearchResults($results) : [];
        } catch (\Throwable $e) {
            Log::debug('Weeb-CLI REST search failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /** @return list<array<string, mixed>> */
    protected function cliSearch(string $query): array
    {
        $json = $this->runCli([
            'api', 'search', $query,
            '--provider', $this->provider,
        ]);

        if (! is_array($json)) {
            return [];
        }

        return $this->normalizeSearchResults($json);
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    protected function restStreams(string $animeId, int $episodeNumber, int $season): ?array
    {
        try {
            $timeout = (int) config('yomu.weeb_cli_timeout', 5);

            $episodes = Http::timeout($timeout)
                ->connectTimeout((int) config('yomu.api_connect_timeout', 3))
                ->withOptions(['verify' => false])
                ->get("{$this->baseUrl}/api/anime/{$animeId}/episodes", [
                    'season' => $season,
                    'provider' => $this->provider,
                ]);

            if (! $episodes->successful()) {
                return null;
            }

            $epList = $episodes->json('episodes') ?? $episodes->json() ?? [];
            $episodeId = $this->pickEpisodeId($epList, $episodeNumber);
            if ($episodeId === null) {
                return null;
            }

            $streams = Http::timeout($timeout)
                ->connectTimeout((int) config('yomu.api_connect_timeout', 3))
                ->withOptions(['verify' => false])
                ->get("{$this->baseUrl}/api/anime/{$animeId}/episodes/{$episodeId}/streams", [
                    'provider' => $this->provider,
                ]);

            if (! $streams->successful()) {
                return null;
            }

            return $this->mapStreams($streams->json());
        } catch (\Throwable $e) {
            Log::debug('Weeb-CLI REST streams failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null
     */
    protected function cliStreams(string $animeId, int $episodeNumber, int $season): ?array
    {
        $json = $this->runCli([
            'api', 'streams', $animeId,
            '--season', (string) $season,
            '--episode', (string) $episodeNumber,
            '--provider', $this->provider,
        ]);

        if (! is_array($json)) {
            return null;
        }

        return $this->mapStreams($json);
    }

    /** @param  array<string, mixed>|list<array<string, mixed>>|null  $payload */
    /** @return array{stream_url: ?string, is_m3u8: bool, headers: array<string, string>, provider: string}|null */
    protected function mapStreams(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $sources = $payload['sources'] ?? $payload['streams'] ?? $payload;
        if (! is_array($sources)) {
            return null;
        }

        $mp4 = null;
        $m3u8 = null;
        $headers = is_array($payload['headers'] ?? null) ? $payload['headers'] : [];

        foreach ($sources as $source) {
            if (! is_array($source)) {
                continue;
            }
            $url = $source['url'] ?? $source['link'] ?? $source['file'] ?? null;
            if (! is_string($url) || $url === '') {
                continue;
            }
            $type = strtolower((string) ($source['type'] ?? $source['quality'] ?? ''));
            $isHls = str_contains($url, '.m3u8') || str_contains($type, 'm3u8') || str_contains($type, 'hls');
            if ($isHls && $m3u8 === null) {
                $m3u8 = $url;
            }
            if (! $isHls && $mp4 === null) {
                $mp4 = $url;
            }
        }

        $streamUrl = $mp4 ?? $m3u8;
        if ($streamUrl === null) {
            return null;
        }

        return [
            'stream_url' => $streamUrl,
            'is_m3u8' => $mp4 === null && $m3u8 !== null,
            'headers' => array_filter($headers, fn ($v) => is_string($v)),
            'provider' => 'weeb-cli',
        ];
    }

    /** @param  list<array<string, mixed>>  $results */
    /** @return list<array<string, mixed>> */
    protected function normalizeSearchResults(array $results): array
    {
        $out = [];
        foreach ($results as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = $row['id'] ?? $row['anime_id'] ?? null;
            if (! is_string($id) && ! is_numeric($id)) {
                continue;
            }
            $out[] = [
                'id' => (string) $id,
                'title' => (string) ($row['title'] ?? $row['name'] ?? 'Unknown'),
            ];
        }

        return $out;
    }

    /** @param  list<array<string, mixed>>|mixed  $epList */
    protected function pickEpisodeId(mixed $epList, int $episodeNumber): ?string
    {
        if (! is_array($epList)) {
            return null;
        }

        foreach ($epList as $ep) {
            if (! is_array($ep)) {
                continue;
            }
            $num = (int) ($ep['episode'] ?? $ep['number'] ?? $ep['episode_number'] ?? 0);
            if ($num === $episodeNumber) {
                $id = $ep['id'] ?? $ep['episode_id'] ?? null;
                if (is_string($id) && $id !== '') {
                    return $id;
                }
            }
        }

        $index = $episodeNumber - 1;
        if (isset($epList[$index]) && is_array($epList[$index])) {
            $id = $epList[$index]['id'] ?? $epList[$index]['episode_id'] ?? null;

            return is_string($id) && $id !== '' ? $id : null;
        }

        return null;
    }

    /** @param  list<string>  $args */
    /** @return array<string, mixed>|list<array<string, mixed>>|null */
    protected function runCli(array $args): ?array
    {
        $invoker = $this->resolveCliInvoker();
        if ($invoker === null) {
            return null;
        }

        try {
            $result = Process::timeout(60)->run(array_merge($invoker, $args));
            if (! $result->successful()) {
                Log::debug('Weeb-CLI command failed', ['output' => $result->errorOutput()]);

                return null;
            }

            $decoded = json_decode(trim($result->output()), true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            Log::debug('Weeb-CLI not runnable', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
