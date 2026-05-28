<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\MangaDexService;
use App\Services\MangaReaderService;
use App\Services\ReadingHistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function __construct(
        protected MangaDexService $mangaDex,
        protected MangaReaderService $reader,
        protected AnalyticsService $analytics,
        protected ReadingHistoryService $readingHistory,
    ) {}

    public function read(string $id, string $chapterId): View|RedirectResponse
    {
        $mangaId = $id;
        $meta = $this->mangaDex->manga($mangaId, false);
        abort_if($meta === null, 404);
        abort_unless($this->analytics->isMangaAccessible(auth()->user(), $mangaId), 404);

        $chapters = $this->mangaDex->chapters($mangaId, 300);

        $index = $this->chapterIndex($chapters, $chapterId);

        if ($index === null) {
            $resolved = $this->mangaDex->chapter($chapterId);
            abort_if($resolved === null || ($resolved['manga_id'] ?? '') !== $mangaId, 404, 'Chapter not found.');

            $current = $resolved;
            $prev = null;
            $next = null;

            if ($chapters === []) {
                $chapters = [$current];
            }
        } else {
            $current = $chapters[$index];
            $prev = $index > 0 ? $chapters[$index - 1] : null;
            $next = $index < count($chapters) - 1 ? $chapters[$index + 1] : null;
        }

        abort_if($chapters === [], 404, 'No chapters available for this manga.');

        $pageResult = $this->reader->chapterPages($chapterId);
        $pages = $pageResult['pages'];
        $pageSource = $pageResult['source'];
        $unavailable = $pages === [];

        $this->analytics->recordMangaView(
            auth()->user(),
            $mangaId,
            $chapterId,
            (string) $meta['title'],
            $meta['cover_url'] ?? null,
        );

        if (auth()->check()) {
            $this->readingHistory->recordChapterRead(
                auth()->user(),
                $mangaId,
                $chapterId,
                $meta,
                $current,
            );
        }

        return view('manga.read', [
            'manga' => $meta,
            'chapters' => $chapters,
            'chapterId' => $chapterId,
            'chapterLabel' => $current['title'],
            'chapterNumber' => $current['chapter'] ?? ($index + 1),
            'pages' => $pages,
            'pageSource' => $pageSource,
            'unavailable' => $unavailable,
            'prevChapter' => $prev,
            'nextChapter' => $next,
        ]);
    }

    /** Legacy route redirect */
    public function readLegacy(string $mangaId, string $chapterId): RedirectResponse
    {
        return redirect()->route('manga.chapter', ['id' => $mangaId, 'chapterId' => $chapterId]);
    }

    /** @param  list<array<string, mixed>>  $chapters */
    protected function chapterIndex(array $chapters, string $chapterId): ?int
    {
        foreach ($chapters as $i => $ch) {
            if (($ch['id'] ?? '') === $chapterId) {
                return $i;
            }
        }

        return null;
    }
}
