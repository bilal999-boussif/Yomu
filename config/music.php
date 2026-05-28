<?php

return [
    'timeout' => (int) env('MUSIC_HTTP_TIMEOUT', 8),
    'connect_timeout' => (int) env('MUSIC_CONNECT_TIMEOUT', 3),
    'search_timeout' => (int) env('MUSIC_SEARCH_TIMEOUT', 5),

    /** Cache TTLs (seconds) */
    'cache_search' => (int) env('MUSIC_CACHE_SEARCH', 3600),
    'cache_song' => (int) env('MUSIC_CACHE_SONG', 86400),
    'cache_stream' => (int) env('MUSIC_CACHE_STREAM', 1800),
    'cache_home' => (int) env('MUSIC_CACHE_HOME', 86400),

    /** BhaskarPanja93 MusicAPI — primary streaming source */
    'musicapi' => [
        'enabled' => (bool) env('MUSICAPI_ENABLED', true),
        'base_url' => env('MUSICAPI_BASE_URL', 'https://bhindi1.ddns.net/music/api'),
        'timeout' => (int) env('MUSICAPI_TIMEOUT', 8),
        'cache_ttl' => (int) env('MUSICAPI_CACHE_TTL', 86400),
    ],

    /** Multi-API playback fallback chain */
    'fallback' => [
        'apis' => ['musicapi', 'yutify', 'spotify_rapid', 'youtube_embed'],
        'cache_ttl' => (int) env('MUSIC_FALLBACK_CACHE_TTL', 86400),
        'timeout' => (int) env('MUSIC_FALLBACK_TIMEOUT', 6),
    ],

    'yutify' => [
        'enabled' => (bool) env('YUTIFY_ENABLED', true),
        'base_url' => env('YUTIFY_BASE_URL', 'https://yutify.koyeb.app'),
    ],

    'spotify_rapidapi' => [
        'enabled' => (bool) env('SPOTIFY_RAPIDAPI_ENABLED', false),
        'key' => env('RAPIDAPI_KEY', ''),
        'host' => env('SPOTIFY_RAPIDAPI_HOST', 'spotify81.p.rapidapi.com'),
    ],

    /** Home "Trending Now" / seed (not tied to user country). */
    'home_trending_query' => env('MUSIC_HOME_TRENDING_QUERY', 'global pop hits 2025'),

    'search_page_size' => (int) env('MUSIC_SEARCH_PAGE_SIZE', 24),
    'search_max_songs' => (int) env('MUSIC_SEARCH_MAX_SONGS', 200),
    'search_max_artists' => (int) env('MUSIC_SEARCH_MAX_ARTISTS', 100),
    'search_max_albums' => (int) env('MUSIC_SEARCH_MAX_ALBUMS', 60),
    'artist_page_size' => 20,
    'playlist_page_size' => 20,

    'audius_hosts' => [
        'https://discoveryprovider.audius.co',
        'https://discoveryprovider2.audius.co',
        'https://discoveryprovider3.audius.co',
    ],

    'piped_hosts' => [
        'https://pipedapi.in.projectsegfau.lt',
        'https://pipedapi.kavin.rocks',
        'https://pipedapi.syncpundit.io',
        'https://api.piped.projectsegfau.lt',
        'https://pipedapi.leptons.xyz',
        'https://api.piped.private.coffee',
    ],

    'invidious_hosts' => [
        'https://inv.nadeko.net',
        'https://invidious.fdn.fr',
    ],

    'saavn_hosts' => [
        'https://saavn.sumit.co/api',
        'https://jiosaavn-api-psi.vercel.app/api',
        'https://jiosaavn-api-ivory.vercel.app/api',
        'https://saavn-api-six.vercel.app/api',
    ],

    'innertube' => [
        'search' => 'https://www.youtube.com/youtubei/v1/search?prettyPrint=false',
        'player' => 'https://www.youtube.com/youtubei/v1/player?prettyPrint=false',
        'client' => [
            'clientName' => 'WEB',
            'clientVersion' => '2.20250201.00.00',
            'hl' => 'en',
            'gl' => 'US',
        ],
    ],

    /** Last-resort full-length demo MP3s when all mirrors fail (royalty-free). */
    'fallback_stream_urls' => [
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
    ],
];
