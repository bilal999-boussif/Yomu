<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(function ($request) {
            return $request->user()?->isAdmin()
                ? route('admin.dashboard')
                : route('home');
        });
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureSiteNotInMaintenance::class);
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'not.admin' => \App\Http\Middleware\EnsureUserIsNotAdmin::class,
            'not.blocked' => \App\Http\Middleware\EnsureUserIsNotBlocked::class,
            'maintenance' => \App\Http\Middleware\EnsureSiteNotInMaintenance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
