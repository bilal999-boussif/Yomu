<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnimeCatalog;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnimeCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AnimeCatalog::query()->orderByDesc('view_count');

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('anime_mal_id', 'like', "%{$search}%");
            });
        }

        if ($request->get('filter') === 'blocked') {
            $query->where('is_blocked', true);
        } elseif ($request->get('filter') === 'featured') {
            $query->where('is_featured', true);
        }

        $anime = $query->paginate(20)->withQueryString();

        return view('admin.anime.index', compact('anime', 'search'));
    }

    public function toggleBlock(int $malId, AnalyticsService $analytics): RedirectResponse
    {
        $item = AnimeCatalog::query()->findOrFail($malId);
        $item->is_blocked = ! $item->is_blocked;
        $item->save();
        $analytics->forgetBlockedCaches();

        return back()->with('status', $item->is_blocked ? 'Anime hidden from listings.' : 'Anime unblocked.');
    }

    public function toggleFeatured(int $malId): RedirectResponse
    {
        $item = AnimeCatalog::query()->findOrFail($malId);
        $item->is_featured = ! $item->is_featured;
        if ($item->is_featured && $item->featured_order === 0) {
            $item->featured_order = (int) AnimeCatalog::query()->where('is_featured', true)->max('featured_order') + 1;
        }
        $item->save();

        return back()->with('status', $item->is_featured ? 'Anime pinned to homepage.' : 'Anime removed from featured.');
    }
}
