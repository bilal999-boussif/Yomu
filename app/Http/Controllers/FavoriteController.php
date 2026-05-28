<?php

namespace App\Http\Controllers;

use App\Models\AnimeFavorite;
use App\Models\MangaFavorite;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(): View
    {
        $perPage = (int) config('yomu.favorites_per_page', 20);

        $mangaFavorites = MangaFavorite::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'manga_page')
            ->withQueryString();

        $animeFavorites = AnimeFavorite::query()
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'anime_page')
            ->withQueryString();

        return view('favorites.index', [
            'mangaFavorites' => $mangaFavorites,
            'animeFavorites' => $animeFavorites,
        ]);
    }
}
