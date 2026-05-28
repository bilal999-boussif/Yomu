<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserReadingHistory;

class ReadingHistoryService
{
    /**
     * @param  array{title: string, cover_url?: string|null, chapter?: string|int|null, chapter_label?: string|null}  $chapter
     */
    public function recordChapterRead(
        User $user,
        string $mangaId,
        string $chapterId,
        array $mangaMeta,
        array $chapter,
    ): void {
        $chapterNumber = $chapter['chapter'] ?? $chapter['chapter_number'] ?? null;

        UserReadingHistory::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'manga_id' => $mangaId,
            ],
            [
                'chapter_id' => $chapterId,
                'manga_title' => (string) ($mangaMeta['title'] ?? 'Unknown manga'),
                'manga_cover' => $mangaMeta['cover_url'] ?? null,
                'chapter_number' => $chapterNumber !== null ? (string) $chapterNumber : null,
                'read_at' => now(),
            ]
        );
    }
}
