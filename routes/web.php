<?php

use App\Http\Controllers\AnimeController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AnimeFavoriteController;
use App\Http\Controllers\MediaProxyController;
use App\Http\Controllers\MangaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Fallback when public/storage symlink is missing (Windows dev). */
Route::get('/storage/profiles/{filename}', function (string $filename): BinaryFileResponse {
    $safe = basename($filename);
    $path = storage_path('app/public/profiles/'.$safe);

    abort_unless(is_file($path), 404);

    return response()->file($path);
})->where('filename', '[a-zA-Z0-9._-]+');

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('home');
});

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'not.blocked'])->group(function () {
    Route::get('/media/manga', [MediaProxyController::class, 'mangaPage'])->name('media.manga');

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/api/search', [SearchController::class, 'api'])->name('search.api');

    Route::get('/manga/{id}', [MangaController::class, 'show'])->name('manga.show');
    Route::post('/manga/{id}/favorite', [MangaController::class, 'toggleFavorite'])->name('manga.favorite');
    Route::get('/manga/{id}/chapter/{chapterId}', [ChapterController::class, 'read'])->name('manga.chapter');
    Route::get('/manga/{mangaId}/read/{chapterId}', [ChapterController::class, 'readLegacy'])->name('manga.read');

    Route::get('/anime', [AnimeController::class, 'index'])->name('anime.index');
    Route::get('/anime/{id}', [AnimeController::class, 'show'])->whereNumber('id')->name('anime.show');
    Route::get('/anime/{id}/watch/{episode}', [AnimeController::class, 'watch'])->whereNumber(['id', 'episode'])->name('anime.watch');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::delete('/profile/reading-history/{history}', [ProfileController::class, 'destroyReadingHistory'])
        ->name('profile.reading-history.destroy');
    Route::delete('/profile/watching-history/{anime}', [ProfileController::class, 'destroyWatchingHistory'])
        ->name('profile.watching-history.destroy');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::post('/feedback', [FeedbackController::class, 'store'])->name('feedback.store');
    Route::get('/profile/feedback', [FeedbackController::class, 'userFeedback'])->name('user.feedback');

    Route::post('/anime/{id}/favorite', [AnimeFavoriteController::class, 'toggle'])->whereNumber('id')->name('anime.favorite');
});

