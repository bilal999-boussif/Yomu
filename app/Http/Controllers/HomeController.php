<?php

namespace App\Http\Controllers;

use App\Models\MangaCatalog;
use App\Services\AnalyticsService;
use App\Services\JikanService;
use App\Services\MangaDexService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected MangaDexService $mangaDex,
        protected JikanService $jikan,
        protected AnalyticsService $analytics,
    ) {}

    public function index(): View
    {
        $blockedManga = $this->analytics->blockedMangaIds();
        $blockedAnime = $this->analytics->blockedAnimeIds();

        $featuredManga = MangaCatalog::query()
            ->where('is_featured', true)
            ->orderBy('featured_order')
            ->limit(12)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->manga_id,
                'title' => $row->title,
                'cover_url' => $row->cover_url ?: $this->placeholderCover($row->title),
                'url' => route('manga.show', $row->manga_id),
            ])
            ->all();

        $trending = $this->filterManga($this->mangaDex->trending(12), $blockedManga);
        $latest = $this->filterManga($this->mangaDex->latest(12), $blockedManga);

        if ($featuredManga !== []) {
            $trending = array_merge($featuredManga, $trending);
            $trending = array_slice($trending, 0, 12);
        }

        $topAnime = $this->filterAnime($this->jikan->topAnime(8), $blockedAnime);

        return view('home', compact('trending', 'latest', 'topAnime', 'featuredManga'));
    }

    /** @param  list<array<string, mixed>>  $items */
    /** @param  list<string>  $blocked */
    /** @return list<array<string, mixed>> */
    protected function filterManga(array $items, array $blocked): array
    {
        return array_values(array_filter(
            $items,
            fn ($item) => ! in_array($item['id'] ?? '', $blocked, true)
        ));
    }

    /** @param  list<array<string, mixed>>  $items */
    /** @param  list<int>  $blocked */
    /** @return list<array<string, mixed>> */
    protected function filterAnime(array $items, array $blocked): array
    {
        return array_values(array_filter(
            $items,
            fn ($item) => ! in_array((int) ($item['mal_id'] ?? 0), $blocked, true)
        ));
    }

    protected function placeholderCover(string $title): string
    {
        return 'https://ui-avatars.com/api/?name='.urlencode($title).'&background=1e1b4b&color=a78bfa&size=512';
    }
}
