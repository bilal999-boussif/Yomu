<?php

namespace App\Console\Commands;

use App\Models\MangaCatalog;
use App\Services\AnalyticsService;
use App\Services\JikanService;
use App\Services\MangaDexService;
use Illuminate\Console\Command;

class PrefetchHomeContent extends Command
{
    protected $signature = 'yomu:prefetch-home';

    protected $description = 'Warm caches for home page manga/anime lists and featured catalog';

    public function handle(MangaDexService $mangaDex, JikanService $jikan, AnalyticsService $analytics): int
    {
        $this->info('Prefetching home content…');

        $analytics->blockedMangaIds();
        $analytics->blockedAnimeIds();

        $mangaDex->trending(12);
        $mangaDex->latest(12);
        $jikan->topAnime(8);

        MangaCatalog::query()
            ->where('is_featured', true)
            ->orderBy('featured_order')
            ->limit(12)
            ->get();

        $this->call('yomu:prefetch-search');

        $this->info('Home caches warmed.');

        return self::SUCCESS;
    }
}
