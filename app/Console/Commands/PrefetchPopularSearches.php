<?php

namespace App\Console\Commands;

use App\Services\SearchService;
use Illuminate\Console\Command;

class PrefetchPopularSearches extends Command
{
    protected $signature = 'yomu:prefetch-search';

    protected $description = 'Warm 1-hour search cache for popular manga/anime (Naruto, One Piece, Attack on Titan, etc.)';

    public function handle(SearchService $search): int
    {
        $this->info('Prefetching popular searches…');

        $count = $search->prefetchPopular();

        $this->info("Cached {$count} popular search queries.");

        return self::SUCCESS;
    }
}
