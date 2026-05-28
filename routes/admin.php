<?php

use App\Http\Controllers\Admin\AnimeCatalogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AdminFeedbackController;
use App\Http\Controllers\Admin\MangaCatalogController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle-block', [UserController::class, 'toggleBlock'])->name('users.toggle-block');

    Route::get('/manga', [MangaCatalogController::class, 'index'])->name('manga.index');
    Route::post('/manga/{mangaId}/toggle-block', [MangaCatalogController::class, 'toggleBlock'])->name('manga.toggle-block');
    Route::post('/manga/{mangaId}/toggle-featured', [MangaCatalogController::class, 'toggleFeatured'])->name('manga.toggle-featured');

    Route::get('/anime', [AnimeCatalogController::class, 'index'])->name('anime.index');
    Route::post('/anime/{malId}/toggle-block', [AnimeCatalogController::class, 'toggleBlock'])->name('anime.toggle-block')->whereNumber('malId');
    Route::post('/anime/{malId}/toggle-featured', [AnimeCatalogController::class, 'toggleFeatured'])->name('anime.toggle-featured')->whereNumber('malId');

    Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics.index');

    Route::get('/feedback', [AdminFeedbackController::class, 'index'])->name('feedback');
    Route::post('/feedback/{feedback}/reply', [AdminFeedbackController::class, 'reply'])->name('feedback.reply');
    Route::patch('/feedback/{feedback}/status', [AdminFeedbackController::class, 'updateStatus'])->name('feedback.status');
    Route::delete('/feedback/{feedback}', [AdminFeedbackController::class, 'destroy'])->name('feedback.destroy');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});
