<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MangaDexService
{
    protected string $base = 'https://api.mangadex.org';

    protected int $timeout;

    protected int $connectTimeout;

    public function __construct()
    {
        $this->timeout = (int) config('yomu.mangadex_timeout', 10);
        $this->connectTimeout = (int) config('yomu.mangadex_connect_timeout', 4);
    }

    /** @return list<array<string, mixed>> */
    public function trending(int $limit = 12): array
    {
        return Cache::remember("md_trending_v2_{$limit}", 1800, fn () => $this->fetchMangaList([
            'limit' => $limit,
            'order[followedCount]' => 'desc',
        ]));
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 12): array
    {
        return Cache::remember("md_latest_v2_{$limit}", 900, fn () => $this->fetchMangaList([
            'limit' => $limit,
            'order[latestUploadedChapter]' => 'desc',
        ]));
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query, int $limit = 24): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $cacheKey = 'md_search_v3_'.md5(strtolower($query))."_{$limit}";

        $ttl = (int) config('yomu.search_cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($query, $limit, $cacheKey) {
            $results = $this->fetchMangaList([
                'title' => $query,
                'limit' => $limit,
            ], ['cover_art', 'author'], requireEnglish: true);

            if ($results === []) {
                $results = $this->fetchMangaList([
                    'title' => $query,
                    'limit' => $limit,
                ], ['cover_art', 'author'], requireEnglish: false);
            }

            if ($results !== []) {
                Cache::put($cacheKey.'_stale', $results, now()->addDays(7));
            }

            return $results !== [] ? $results : $this->staleList($cacheKey);
        });
    }

    /** @return array<string, mixed>|null */
    public function manga(string $id, bool $includeChapters = true, ?int $chapterLimit = null): ?array
    {
        $limit = $chapterLimit ?? (int) config('yomu.manga_chapter_prefetch_limit', 200);
        $cacheKey = 'md_manga_v4_'.$id.'_'.($includeChapters ? 'c'.$limit : 'meta');

        return Cache::remember($cacheKey, 3600, function () use ($id, $includeChapters, $limit) {
            $response = $this->http()->get($this->mangaDetailUrl($id));

            if (! $response->successful()) {
                return null;
            }

            $included = $response->json('included') ?? [];
            $data = $response->json('data');
            if (! is_array($data)) {
                return null;
            }

            $mapped = $this->mapManga($data, $included);
            if ($includeChapters) {
                $mapped['chapters'] = $this->chapters($id, $limit);
            } else {
                $mapped['chapters'] = [];
            }

            return $mapped;
        });
    }

    /** @return list<array<string, mixed>> */
    public function chapters(string $mangaId, int $limit = 500): array
    {
        return Cache::remember("md_chapters_v3_{$mangaId}_{$limit}", 3600, function () use ($mangaId, $limit) {
            $all = [];
            $offset = 0;
            $pageSize = 100;

            while (count($all) < $limit) {
                $batch = min($pageSize, $limit - count($all));
                $url = "{$this->base}/manga/{$mangaId}/feed"
                    .'?translatedLanguage[]=en'
                    .'&order[chapter]=asc'
                    ."&limit={$batch}"
                    ."&offset={$offset}";

                $response = $this->http()->get($url);
                if (! $response->successful()) {
                    break;
                }

                $rows = $response->json('data') ?? [];
                if ($rows === []) {
                    break;
                }

                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $attrs = $row['attributes'] ?? [];
                    $chapter = $attrs['chapter'] ?? null;
                    $chapterTitle = trim((string) ($attrs['title'] ?? ''));
                    $label = $chapter !== null && $chapter !== ''
                        ? 'Chapter '.$chapter.($chapterTitle ? " — {$chapterTitle}" : '')
                        : ($chapterTitle ?: 'Chapter');

                    $all[] = [
                        'id' => (string) ($row['id'] ?? ''),
                        'chapter' => $chapter,
                        'title' => $label,
                        'pages' => (int) ($attrs['pages'] ?? 0),
                        'published_at' => $attrs['readableAt'] ?? $attrs['publishAt'] ?? null,
                    ];
                }

                $offset += count($rows);
                if (count($rows) < $batch) {
                    break;
                }
            }

            return $all;
        });
    }

    /** @return array{id: string, manga_id: string, chapter: ?string, title: string}|null */
    public function chapter(string $chapterId): ?array
    {
        return Cache::remember("md_chapter_meta_v1_{$chapterId}", 3600, function () use ($chapterId) {
            $response = $this->http()->get("{$this->base}/chapter/{$chapterId}?includes[]=manga");

            if (! $response->successful()) {
                return null;
            }

            $row = $response->json('data');
            if (! is_array($row)) {
                return null;
            }

            $attrs = $row['attributes'] ?? [];
            $chapter = $attrs['chapter'] ?? null;
            $chapterTitle = trim((string) ($attrs['title'] ?? ''));
            $label = $chapter !== null && $chapter !== ''
                ? 'Chapter '.$chapter.($chapterTitle ? " — {$chapterTitle}" : '')
                : ($chapterTitle ?: 'Chapter');

            $mangaId = null;
            foreach ($row['relationships'] ?? [] as $rel) {
                if (is_array($rel) && ($rel['type'] ?? '') === 'manga' && is_string($rel['id'] ?? null)) {
                    $mangaId = $rel['id'];
                    break;
                }
            }

            if ($mangaId === null) {
                return null;
            }

            return [
                'id' => (string) ($row['id'] ?? $chapterId),
                'manga_id' => $mangaId,
                'chapter' => $chapter,
                'title' => $label,
                'pages' => (int) ($attrs['pages'] ?? 0),
                'published_at' => $attrs['readableAt'] ?? $attrs['publishAt'] ?? null,
            ];
        });
    }

    /**
     * @return array{pages: list<string>, base_url: string, chapter_hash: string}|null
     */
    public function chapterPages(string $chapterId, bool $fresh = false, bool $preferSaver = false): ?array
    {
        $cacheKey = 'md_pages_v3_'.$chapterId.($preferSaver ? '_saver' : '');

        $fetch = fn () => $this->fetchChapterPages($chapterId, $preferSaver);

        if ($fresh) {
            $result = $fetch();
        } else {
            $result = Cache::remember($cacheKey, 3600, $fetch);
        }

        if (is_array($result) && ($result['pages'] ?? []) === []) {
            Cache::forget($cacheKey);
        }

        return $result;
    }

    /** @return array{pages: list<string>, base_url: string, chapter_hash: string}|null */
    protected function fetchChapterPages(string $chapterId, bool $preferSaver): ?array
    {
        $response = $this->http()->retry(3, 400, throw: false)
            ->get("{$this->base}/at-home/server/{$chapterId}");

        if (! $response->successful()) {
            Log::debug('MangaDex at-home failed', ['chapter' => $chapterId, 'status' => $response->status()]);

            return null;
        }

        $base = rtrim((string) $response->json('baseUrl'), '/');
        $chapter = $response->json('chapter');
        if ($base === '' || ! is_array($chapter)) {
            return null;
        }

        $hash = (string) ($chapter['hash'] ?? '');
        if ($hash === '') {
            return ['base_url' => $base, 'chapter_hash' => '', 'pages' => []];
        }

        $dataFiles = is_array($chapter['data'] ?? null) ? $chapter['data'] : [];
        $saverFiles = is_array($chapter['dataSaver'] ?? null) ? $chapter['dataSaver'] : [];

        $files = $preferSaver && $saverFiles !== [] ? $saverFiles : $dataFiles;
        $pathPrefix = ($files === $saverFiles && $saverFiles !== []) ? 'data-saver' : 'data';

        if ($files === [] && $saverFiles !== []) {
            $files = $saverFiles;
            $pathPrefix = 'data-saver';
        }

        if ($files === [] && $dataFiles !== []) {
            $files = $dataFiles;
            $pathPrefix = 'data';
        }

        if ($files === []) {
            return ['base_url' => $base, 'chapter_hash' => $hash, 'pages' => []];
        }

        $pages = [];
        foreach ($files as $file) {
            if (is_string($file) && $file !== '') {
                $pages[] = "{$base}/{$pathPrefix}/{$hash}/{$file}";
            }
        }

        return [
            'base_url' => $base,
            'chapter_hash' => $hash,
            'pages' => $pages,
        ];
    }

    /**
     * @param  array<string, scalar>  $params
     * @param  list<string>  $includes
     * @return list<array<string, mixed>>
     */
    protected function fetchMangaList(array $params, array $includes = ['cover_art', 'author'], bool $requireEnglish = true): array
    {
        $response = $this->http()->get($this->mangaListUrl($params, $includes, $requireEnglish));

        if (! $response->successful()) {
            Log::warning('MangaDex list request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
                'params' => $params,
            ]);

            return [];
        }

        return $this->mapMangaList($response->json('data') ?? [], $response->json('included') ?? []);
    }

    /** @param  list<array<string, mixed>>  $items */
    /** @param  list<array<string, mixed>>  $included */
    /** @return list<array<string, mixed>> */
    protected function mapMangaList(array $items, array $included): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $mapped = $this->mapManga($item, $included);
            if ($mapped !== null) {
                $out[] = $mapped;
            }
        }

        return $out;
    }

    /** @param  list<array<string, mixed>>  $included */
    /** @return array<string, mixed>|null */
    protected function mapManga(array $item, array $included): ?array
    {
        $id = $item['id'] ?? null;
        if (! is_string($id) || $id === '') {
            return null;
        }

        $attrs = $item['attributes'] ?? [];
        $title = $this->pickTitle($attrs);
        $desc = $attrs['description']['en'] ?? $attrs['description']['ja'] ?? '';
        if (is_array($desc)) {
            $desc = implode("\n", $desc);
        }
        $desc = trim(strip_tags((string) $desc));

        return [
            'id' => $id,
            'title' => $title,
            'description' => $desc !== '' ? $desc : 'No description available.',
            'status' => ucfirst((string) ($attrs['status'] ?? 'unknown')),
            'year' => $attrs['year'] ?? null,
            'content_rating' => $attrs['contentRating'] ?? 'safe',
            'tags' => $this->extractTags($attrs),
            'cover_url' => $this->coverUrl($item, $included, '512'),
            'cover_url_thumb' => $this->coverUrl($item, $included, '256'),
            'author' => $this->relationName($item, $included, 'author') ?: 'Unknown author',
            'artist' => $this->relationName($item, $included, 'artist') ?: null,
            'url' => route('manga.show', $id),
        ];
    }

    /** @param  array<string, mixed>  $attrs */
    protected function pickTitle(array $attrs): string
    {
        $titles = $attrs['title'] ?? [];
        if (! is_array($titles)) {
            return 'Untitled';
        }

        return $titles['en']
            ?? $titles['ja-ro']
            ?? $titles['ja']
            ?? (string) reset($titles)
            ?: 'Untitled';
    }

    /** @param  array<string, mixed>  $attrs */
    /** @return list<string> */
    protected function extractTags(array $attrs): array
    {
        $tags = [];
        foreach ($attrs['tags'] ?? [] as $tag) {
            if (! is_array($tag)) {
                continue;
            }
            $name = $tag['attributes']['name']['en'] ?? null;
            if (is_string($name) && $name !== '') {
                $tags[] = $name;
            }
        }

        return array_slice(array_unique($tags), 0, 8);
    }

    /**
     * MangaDex CDN cover URL.
     *
     * @see https://api.mangadex.org/docs/03-manga/covers/
     */
    public function coverCdnUrl(string $mangaId, string $fileName, string $size = '512'): string
    {
        $fileName = trim($fileName);
        $size = in_array($size, ['256', '512'], true) ? $size : '512';

        return "https://uploads.mangadex.org/covers/{$mangaId}/{$fileName}.{$size}.jpg";
    }

    /** @param  list<array<string, mixed>>  $included */
    protected function coverUrl(array $item, array $included, string $size = '512'): string
    {
        $mangaId = (string) ($item['id'] ?? '');
        if ($mangaId === '') {
            return $this->placeholderCover($item);
        }

        $fileName = $this->coverFileNameFromRelationships($item);
        if ($fileName === null) {
            $fileName = $this->coverFileNameFromIncluded($item, $included);
        }

        if ($fileName !== null) {
            return $this->coverCdnUrl($mangaId, $fileName, $size);
        }

        return $this->placeholderCover($item);
    }

    /** @param  array<string, mixed>  $item */
    protected function coverFileNameFromRelationships(array $item): ?string
    {
        foreach ($item['relationships'] ?? [] as $rel) {
            if (! is_array($rel) || ($rel['type'] ?? '') !== 'cover_art') {
                continue;
            }
            $file = $rel['attributes']['fileName'] ?? null;
            if (is_string($file) && $file !== '') {
                return $file;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<array<string, mixed>>  $included
     */
    protected function coverFileNameFromIncluded(array $item, array $included): ?string
    {
        foreach ($item['relationships'] ?? [] as $rel) {
            if (! is_array($rel) || ($rel['type'] ?? '') !== 'cover_art') {
                continue;
            }
            $coverId = $rel['id'] ?? '';
            foreach ($included as $inc) {
                if (! is_array($inc)) {
                    continue;
                }
                if (($inc['id'] ?? '') === $coverId && ($inc['type'] ?? '') === 'cover_art') {
                    $file = $inc['attributes']['fileName'] ?? null;

                    return is_string($file) && $file !== '' ? $file : null;
                }
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $item */
    protected function placeholderCover(array $item): string
    {
        $name = urlencode($this->pickTitle($item['attributes'] ?? []));

        return "https://ui-avatars.com/api/?name={$name}&background=1e1b4b&color=a78bfa&size=512&bold=true";
    }

    /** @param  list<array<string, mixed>>  $included */
    protected function relationName(array $item, array $included, string $type): ?string
    {
        foreach ($item['relationships'] ?? [] as $rel) {
            if (! is_array($rel) || ($rel['type'] ?? '') !== $type) {
                continue;
            }

            $embedded = $rel['attributes']['name'] ?? null;
            if (is_string($embedded) && trim($embedded) !== '') {
                return trim($embedded);
            }

            $relId = $rel['id'] ?? '';
            foreach ($included as $inc) {
                if (! is_array($inc)) {
                    continue;
                }
                if (($inc['id'] ?? '') === $relId && ($inc['type'] ?? '') === $type) {
                    $name = $inc['attributes']['name'] ?? '';

                    return is_string($name) && $name !== '' ? $name : null;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, scalar>  $params
     * @param  list<string>  $includes
     */
    protected function mangaListUrl(array $params, array $includes = ['cover_art', 'author'], bool $requireEnglish = true): string
    {
        return "{$this->base}/manga?".$this->buildMangaDexQuery($params, $includes, $requireEnglish);
    }

    /** @return list<array<string, mixed>> */
    protected function staleList(string $cacheKey): array
    {
        $stale = Cache::get($cacheKey.'_stale');

        return is_array($stale) ? $stale : [];
    }

    protected function mangaDetailUrl(string $id): string
    {
        return "{$this->base}/manga/{$id}?".$this->buildMangaDexQuery([], ['cover_art', 'author', 'artist']);
    }

    /**
     * @param  array<string, scalar>  $params
     * @param  list<string>  $includes
     */
    protected function buildMangaDexQuery(array $params, array $includes = ['cover_art', 'author'], bool $requireEnglish = true): string
    {
        $parts = [];
        foreach ($includes as $inc) {
            $parts[] = 'includes[]='.rawurlencode($inc);
        }
        foreach (['safe', 'suggestive'] as $rating) {
            $parts[] = 'contentRating[]='.rawurlencode($rating);
        }
        if ($requireEnglish) {
            $parts[] = 'availableTranslatedLanguage[]=en';
        }

        foreach ($params as $key => $value) {
            $parts[] = rawurlencode((string) $key).'='.rawurlencode((string) $value);
        }

        return implode('&', $parts);
    }

    protected function http()
    {
        return Http::connectTimeout($this->connectTimeout)
            ->timeout($this->timeout)
            ->withOptions(['verify' => $this->sslVerify()])
            ->withHeaders([
                'User-Agent' => 'Yomu/1.0 (Laravel Manga Reader; +local)',
                'Accept' => 'application/json',
            ])
            ->retry(1, 150, throw: false);
    }

    protected function sslVerify(): bool|string
    {
        if (app()->environment('local')) {
            return false;
        }

        $cacert = base_path('cacert.pem');

        return is_file($cacert) ? $cacert : true;
    }
}
