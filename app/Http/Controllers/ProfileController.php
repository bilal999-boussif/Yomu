<?php

namespace App\Http\Controllers;

use App\Models\AnimeFavorite;
use App\Models\Feedback;
use App\Models\MangaFavorite;
use App\Models\RecentlyViewedAnime;
use App\Models\UserReadingHistory;
use App\Support\Avatar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();

        $listLimit = (int) config('yomu.favorites_per_page', 20);

        $favoriteManga = MangaFavorite::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit($listLimit)
            ->get();

        $favoriteAnime = AnimeFavorite::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit($listLimit)
            ->get();

        $readingHistory = UserReadingHistory::query()
            ->where('user_id', $user->id)
            ->orderByDesc('read_at')
            ->limit($listLimit)
            ->get();

        $watchingHistory = RecentlyViewedAnime::query()
            ->where('user_id', $user->id)
            ->orderByDesc('viewed_at')
            ->limit($listLimit * 2)
            ->get()
            ->unique('anime_mal_id')
            ->take($listLimit)
            ->values();

        $myFeedback = Feedback::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit($listLimit)
            ->get();

        return view('profile.show', [
            'user' => $user,
            'avatarUrl' => Avatar::url($user, 256),
            'favoriteManga' => $favoriteManga,
            'favoriteAnime' => $favoriteAnime,
            'readingHistory' => $readingHistory,
            'watchingHistory' => $watchingHistory,
            'myFeedback' => $myFeedback,
        ]);
    }

    public function destroyReadingHistory(UserReadingHistory $history): JsonResponse
    {
        abort_unless($history->user_id === auth()->id(), 403);

        $history->delete();

        return response()->json(['ok' => true]);
    }

    public function destroyWatchingHistory(RecentlyViewedAnime $anime): JsonResponse
    {
        abort_unless($anime->user_id === auth()->id(), 403);

        $anime->delete();

        return response()->json(['ok' => true]);
    }

    public function edit(): View
    {
        $user = auth()->user();

        return view('profile.edit', [
            'user' => $user,
            'avatarUrl' => Avatar::url($user, 256),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'remove_picture' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('remove_picture')) {
            $this->deleteProfilePicture($user);
            $user->profile_picture = null;
            $user->profile_photo = null;
        }

        if ($request->hasFile('profile_picture')) {
            $this->deleteProfilePicture($user);
            Storage::disk('public')->makeDirectory('profiles');
            $stored = $request->file('profile_picture')->store('profiles', 'public');
            $filename = basename($stored);
            $user->profile_picture = $filename;
            $user->profile_photo = $filename;
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->save();

        return redirect()->route('profile.show')->with('status', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()->route('profile.edit')->with('status', 'Password changed successfully.');
    }

    protected function deleteProfilePicture($user): void
    {
        Avatar::deleteForUser($user);
    }
}
