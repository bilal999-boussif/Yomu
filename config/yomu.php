<?php

return [

    /** Search result cache TTL (seconds) — 1 hour */
    'search_cache_ttl' => (int) env('YOMU_SEARCH_CACHE_TTL', 3600),

    /** Max wait for external APIs (seconds) — keeps UI responsive */
    'api_timeout' => min(30, max(3, (int) env('YOMU_API_TIMEOUT', 5))),
    'api_connect_timeout' => min(10, max(2, (int) env('YOMU_API_CONNECT_TIMEOUT', 3))),

    /** HTTP timeouts for MangaDex / Jikan (seconds) */
    'mangadex_timeout' => min(30, max(3, (int) env('YOMU_MANGADEX_TIMEOUT', 5))),
    'mangadex_connect_timeout' => min(10, max(2, (int) env('YOMU_MANGADEX_CONNECT_TIMEOUT', 3))),
    'jikan_timeout' => min(30, max(3, (int) env('YOMU_JIKAN_TIMEOUT', 5))),
    'jikan_connect_timeout' => min(10, max(2, (int) env('YOMU_JIKAN_CONNECT_TIMEOUT', 3))),

    'consumet_url' => rtrim((string) env('CONSUMET_URL', 'https://api.consumet.org'), '/'),
    'consumet_timeout' => min(30, max(3, (int) env('YOMU_CONSUMET_TIMEOUT', 5))),

    'hianime_timeout' => min(30, max(3, (int) env('YOMU_HIANIME_TIMEOUT', 8))),
    'weeb_cli_timeout' => min(30, max(2, (int) env('YOMU_WEEB_CLI_TIMEOUT', 5))),

    /** List page sizes */
    'favorites_per_page' => (int) env('YOMU_FAVORITES_PER_PAGE', 20),
    'chapters_per_page' => (int) env('YOMU_CHAPTERS_PER_PAGE', 20),
    'manga_chapter_prefetch_limit' => (int) env('YOMU_MANGA_CHAPTER_LIMIT', 200),

    'weeb_cli_url' => rtrim((string) env('WEEB_CLI_URL', 'http://127.0.0.1:8080'), '/'),
    'weeb_cli_provider' => env('WEEB_CLI_PROVIDER', 'hianime'),
    'weeb_cli_binary' => env('WEEB_CLI_BINARY', 'weeb-cli'),

    /** @var list<string> */
    'hianime_api_urls' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('HIANIME_API_URLS', env('HIANIME_API_URL', 'https://aniwatch-api-14-five.vercel.app,https://aniwatch-api.vercel.app')))
    ))),

    /** Consumet /anime/{provider} fallbacks when meta API is slow */
    'consumet_anime_providers' => ['hianime', 'animekai', 'zoro'],
    'manga_proxy_pages' => filter_var(env('MANGA_PROXY_PAGES', true), FILTER_VALIDATE_BOOL),

    /**
     * Warm these searches in cache (manga + anime) via: php artisan yomu:prefetch-search
     *
     * @var list<array{q: string, type: string}>
     */
    'popular_searches' => [
        ['q' => 'Naruto', 'type' => 'manga'],
        ['q' => 'Naruto', 'type' => 'anime'],
        ['q' => 'One Piece', 'type' => 'manga'],
        ['q' => 'One Piece', 'type' => 'anime'],
        ['q' => 'Attack on Titan', 'type' => 'manga'],
        ['q' => 'Attack on Titan', 'type' => 'anime'],
    ],

];
