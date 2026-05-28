<?php

namespace App\Http\Controllers;

use App\Models\AnimeFavorite;
use App\Services\JikanService;
use Illuminate\Http\JsonResponse;

class AnimeFavoriteController extends Controller
{
    public function __construct(protected JikanService $jikan) {}

    public function toggle(int $id): JsonResponse
    {
        $anime = $this->jikan->anime($id);
        abort_if($anime === null, 404);

        $existing = AnimeFavorite::query()
            ->where('user_id', auth()->id())
            ->where('anime_mal_id', $id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['favorited' => false]);
        }

        AnimeFavorite::query()->create([
            'user_id' => auth()->id(),
            'anime_mal_id' => $id,
            'title' => $anime['title'],
            'cover_url' => $anime['cover_url'] ?? null,
        ]);

        return response()->json(['favorited' => true]);
    }
}
