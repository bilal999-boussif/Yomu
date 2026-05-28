<?php

namespace App\Http\Controllers;

use App\Models\LikedSong;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LikedSongController extends Controller
{
    public function index(): JsonResponse
    {
        $ids = auth()->user()->likedSongs()->pluck('song_id');

        return response()->json(['liked' => $ids]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'song_id' => ['required', 'string'],
            'title' => ['required', 'string'],
            'artist' => ['nullable', 'string'],
            'album' => ['nullable', 'string'],
            'duration' => ['nullable', 'integer'],
            'image_url' => ['nullable', 'string'],
        ]);

        $user = auth()->user();
        $existing = $user->likedSongs()->where('song_id', $validated['song_id'])->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['liked' => false]);
        }

        LikedSong::create([...$validated, 'user_id' => $user->id]);

        return response()->json(['liked' => true]);
    }
}
