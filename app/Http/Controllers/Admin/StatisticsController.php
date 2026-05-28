<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnimeCatalog;
use App\Models\AnimeView;
use App\Models\MangaCatalog;
use App\Models\MangaView;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function index(): View
    {
        $registrations7 = $this->registrationsByDay(7);
        $registrations30 = $this->registrationsByDay(30);
        $dailyActive = $this->dailyActiveUsers(7);

        $topManga = MangaCatalog::query()
            ->orderByDesc('view_count')
            ->limit(10)
            ->get();

        if ($topManga->isEmpty()) {
            $topManga = MangaView::query()
                ->select('manga_id', 'title', DB::raw('COUNT(*) as view_count'))
                ->groupBy('manga_id', 'title')
                ->orderByDesc('view_count')
                ->limit(10)
                ->get()
                ->map(fn ($row) => (object) [
                    'manga_id' => $row->manga_id,
                    'title' => $row->title ?? $row->manga_id,
                    'view_count' => $row->view_count,
                ]);
        }

        $topAnime = AnimeCatalog::query()
            ->orderByDesc('view_count')
            ->limit(10)
            ->get();

        if ($topAnime->isEmpty()) {
            $topAnime = AnimeView::query()
                ->select('anime_mal_id', 'title', DB::raw('COUNT(*) as view_count'))
                ->groupBy('anime_mal_id', 'title')
                ->orderByDesc('view_count')
                ->limit(10)
                ->get()
                ->map(fn ($row) => (object) [
                    'anime_mal_id' => $row->anime_mal_id,
                    'title' => $row->title ?? 'Anime #'.$row->anime_mal_id,
                    'view_count' => $row->view_count,
                ]);
        }

        return view('admin.statistics.index', compact(
            'registrations7',
            'registrations30',
            'dailyActive',
            'topManga',
            'topAnime',
        ));
    }

    /** @return list<array{date: string, count: int}> */
    protected function registrationsByDay(int $days): array
    {
        $rows = User::query()
            ->where('role', '!=', 'admin')
            ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $out[] = [
                'date' => $date,
                'label' => now()->subDays($i)->format('M j'),
                'count' => (int) ($rows[$date] ?? 0),
            ];
        }

        return $out;
    }

    /** @return list<array{date: string, count: int}> */
    protected function dailyActiveUsers(int $days): array
    {
        $rows = UserActivity::query()
            ->where('last_active_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->select(DB::raw('DATE(last_active_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $out[] = [
                'date' => $date,
                'label' => now()->subDays($i)->format('M j'),
                'count' => (int) ($rows[$date] ?? 0),
            ];
        }

        return $out;
    }
}
