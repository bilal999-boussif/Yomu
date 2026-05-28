<?php

namespace App\Services;

use App\Models\AnimeCatalog;
use App\Models\AnimeView;
use App\Models\MangaCatalog;
use App\Models\MangaView;
use App\Models\User;
use App\Models\RecentlyViewedAnime;
use App\Models\UserReadingHistory;
use App\Models\UserActivity;
use Illuminate\Support\Facades\Cache;

class AnalyticsService
{
    /** @return list<string> */
    public function blockedMangaIds(): array
    {
        return Cache::remember('yomu_blocked_manga_ids', 300, fn () => MangaCatalog::query()
            ->where('is_blocked', true)
            ->pluck('manga_id')
            ->all());
    }

    /** @return list<int> */
    public function blockedAnimeIds(): array
    {
        return Cache::remember('yomu_blocked_anime_ids', 300, fn () => AnimeCatalog::query()
            ->where('is_blocked', true)
            ->pluck('anime_mal_id')
            ->all());
    }

    public function forgetBlockedCaches(): void
    {
        Cache::forget('yomu_blocked_manga_ids');
        Cache::forget('yomu_blocked_anime_ids');
    }

    /** Blocked manga stay readable when the user already has them in reading history. */
    public function isMangaAccessible(?User $user, string $mangaId): bool
    {
        if (! in_array($mangaId, $this->blockedMangaIds(), true)) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return UserReadingHistory::query()
            ->where('user_id', $user->id)
            ->where('manga_id', $mangaId)
            ->exists();
    }

    /** Blocked anime stay watchable when the user already has them in watching history. */
    public function isAnimeAccessible(?User $user, int $animeMalId): bool
    {
        if (! in_array($animeMalId, $this->blockedAnimeIds(), true)) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return RecentlyViewedAnime::query()
            ->where('user_id', $user->id)
            ->where('anime_mal_id', $animeMalId)
            ->exists();
    }

    public function recordLogin(User $user): void
    {
        $user->last_login_at = now();
        $user->save();

        $activity = UserActivity::query()->firstOrNew(['user_id' => $user->id]);
        $activity->last_login_at = now();
        $activity->last_active_at = now();
        $activity->login_count = (int) ($activity->login_count ?? 0) + 1;
        $activity->save();
    }

    public function touchActivity(User $user): void
    {
        UserActivity::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['last_active_at' => now()]
        );
    }

    public function recordMangaView(
        ?User $user,
        string $mangaId,
        ?string $chapterId,
        string $title,
        ?string $coverUrl = null,
    ): void {
        MangaView::query()->create([
            'user_id' => $user?->id,
            'manga_id' => $mangaId,
            'chapter_id' => $chapterId,
            'title' => $title,
            'cover_url' => $coverUrl,
            'viewed_at' => now(),
        ]);

        $catalog = MangaCatalog::query()->firstOrNew(['manga_id' => $mangaId]);
        $catalog->title = $title;
        if ($coverUrl) {
            $catalog->cover_url = $coverUrl;
        }
        $catalog->view_count = (int) $catalog->view_count + 1;
        $catalog->save();

        if ($user) {
            $this->touchActivity($user);
        }
    }

    public function recordAnimeView(
        ?User $user,
        int $malId,
        ?int $episodeNumber,
        string $title,
        ?string $coverUrl = null,
    ): void {
        AnimeView::query()->create([
            'user_id' => $user?->id,
            'anime_mal_id' => $malId,
            'episode_number' => $episodeNumber,
            'title' => $title,
            'cover_url' => $coverUrl,
            'viewed_at' => now(),
        ]);

        $catalog = AnimeCatalog::query()->firstOrNew(['anime_mal_id' => $malId]);
        $catalog->title = $title;
        if ($coverUrl) {
            $catalog->cover_url = $coverUrl;
        }
        $catalog->view_count = (int) $catalog->view_count + 1;
        $catalog->save();

        if ($user) {
            $this->touchActivity($user);
        }
    }
}
