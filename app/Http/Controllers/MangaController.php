<?php

namespace App\Http\Controllers;

use App\Models\MangaFavorite;
use App\Services\AnalyticsService;
use App\Services\MangaDexService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MangaController extends Controller
{
    public function __construct(
        protected MangaDexService $mangaDex,
        protected AnalyticsService $analytics,
    ) {}

    public function show(string $id): View
    {
        $chapterLimit = (int) config('yomu.manga_chapter_prefetch_limit', 200);
        $manga = $this->mangaDex->manga($id, true, $chapterLimit);

        abort_if($manga === null, 404);
        abort_unless($this->analytics->isMangaAccessible(auth()->user(), $id), 404);

        $this->analytics->recordMangaView(
            auth()->user(),
            $id,
            null,
            (string) $manga['title'],
            $manga['cover_url'] ?? null,
        );

        $isFavorite = auth()->check() && MangaFavorite::query()
            ->where('user_id', auth()->id())
            ->where('manga_id', $id)
            ->exists();

        $chapters = collect($manga['chapters'] ?? [])->reverse()->values();
        $perPage = (int) config('yomu.chapters_per_page', 20);
        $chapterPage = max(1, (int) request('cp', 1));
        $chapterPaginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $chapters->forPage($chapterPage, $perPage)->values(),
            $chapters->count(),
            $perPage,
            $chapterPage,
            ['path' => request()->url(), 'pageName' => 'cp']
        );

        return view('manga.show', compact('manga', 'isFavorite', 'chapterPaginator'));
    }

    public function toggleFavorite(Request $request, string $id): JsonResponse
    {
        $manga = $this->mangaDex->manga($id, false);
        abort_if($manga === null, 404);

        $existing = MangaFavorite::query()
            ->where('user_id', auth()->id())
            ->where('manga_id', $id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['favorited' => false]);
        }

        MangaFavorite::query()->create([
            'user_id' => auth()->id(),
            'manga_id' => $id,
            'title' => $manga['title'],
            'author' => $manga['author'],
            'cover_url' => $manga['cover_url'],
        ]);

        return response()->json(['favorited' => true]);
    }
}
