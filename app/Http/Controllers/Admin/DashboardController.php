<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnimeView;
use App\Models\MangaView;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalUsers = User::query()->where('role', '!=', 'admin')->count();
        $totalMangaViews = MangaView::query()->count();
        $totalAnimeViews = AnimeView::query()->count();
        $totalChapterViews = MangaView::query()->whereNotNull('chapter_id')->count();
        $totalEpisodeViews = AnimeView::query()->whereNotNull('episode_number')->count();

        $activeToday = UserActivity::query()
            ->where('last_active_at', '>=', now()->startOfDay())
            ->count();

        $activeWeek = UserActivity::query()
            ->where('last_active_at', '>=', now()->subDays(7))
            ->count();

        $newUsersWeek = User::query()
            ->where('role', '!=', 'admin')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalMangaViews',
            'totalAnimeViews',
            'totalChapterViews',
            'totalEpisodeViews',
            'activeToday',
            'activeWeek',
            'newUsersWeek',
        ));
    }
}
