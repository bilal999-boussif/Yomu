<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class MangaReaderService
{
    public function __construct(
        protected MangaDexService $mangaDex,
        protected ConsumetMangaService $consumetManga,
    ) {}

    /**
     * @return array{pages: list<string>, source: string, proxied: bool}
     */
    public function chapterPages(string $chapterId): array
    {
        $pageData = $this->mangaDex->chapterPages($chapterId, fresh: false);
        $pages = $pageData['pages'] ?? [];

        if ($pages !== []) {
            return $this->wrap($pages, 'mangadex');
        }

        $pageData = $this->mangaDex->chapterPages($chapterId, fresh: true, preferSaver: false);
        $pages = $pageData['pages'] ?? [];
        if ($pages !== []) {
            return $this->wrap($pages, 'mangadex-saver');
        }

        $consumet = $this->consumetManga->chapterPages($chapterId);
        if ($consumet !== []) {
            return $this->wrap($consumet, 'consumet');
        }

        Log::warning('Manga chapter pages unavailable', ['chapter_id' => $chapterId]);

        return [
            'pages' => [],
            'source' => 'none',
            'proxied' => false,
        ];
    }

    /** @param  list<string>  $pages */
    /** @return array{pages: list<string>, source: string, proxied: bool} */
    protected function wrap(array $pages, string $source): array
    {
        if (! config('yomu.manga_proxy_pages', true)) {
            return [
                'pages' => $pages,
                'source' => $source,
                'proxied' => false,
            ];
        }

        return [
            'pages' => array_map(
                fn (string $url) => route('media.manga', ['u' => $this->encodeUrl($url)]),
                $pages
            ),
            'source' => $source,
            'proxied' => true,
        ];
    }

    protected function encodeUrl(string $url): string
    {
        return rtrim(strtr(base64_encode($url), '+/', '-_'), '=');
    }
}
