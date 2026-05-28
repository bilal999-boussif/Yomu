<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MangaCatalog;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MangaCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $query = MangaCatalog::query()->orderByDesc('view_count');

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('manga_id', 'like', "%{$search}%");
            });
        }

        if ($request->get('filter') === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($request->get('filter') === 'featured') {
            $query->where('is_featured', true);
        }

        $manga = $query->paginate(20)->withQueryString();

        return view('admin.manga.index', compact('manga', 'search'));
    }

    public function toggleBlock(string $mangaId, AnalyticsService $analytics): RedirectResponse
    {
        $item = MangaCatalog::query()->findOrFail($mangaId);
        $item->is_blocked = ! $item->is_blocked;
        $item->save();
        $analytics->forgetBlockedCaches();

        return back()->with('status', $item->is_blocked ? 'Manga hidden from search.' : 'Manga unblocked.');
    }

    public function toggleFeatured(string $mangaId): RedirectResponse
    {
        $item = MangaCatalog::query()->findOrFail($mangaId);
        $item->is_featured = ! $item->is_featured;
        if ($item->is_featured && $item->featured_order === 0) {
            $item->featured_order = (int) MangaCatalog::query()->where('is_featured', true)->max('featured_order') + 1;
        }
        $item->save();

        return back()->with('status', $item->is_featured ? 'Manga pinned to homepage.' : 'Manga removed from featured.');
    }
}
