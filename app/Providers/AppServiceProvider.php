<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $cacert = base_path('cacert.pem');
        if ($this->app->environment('local')) {
            Http::globalOptions(['verify' => is_file($cacert) ? $cacert : false]);
        } elseif (is_file($cacert)) {
            Http::globalOptions(['verify' => $cacert]);
        }

        $this->ensureProfileStorage();
    }

    protected function ensureProfileStorage(): void
    {
        $publicRoot = storage_path('app/public');
        File::ensureDirectoryExists($publicRoot.'/profiles');

        $link = public_path('storage');

        if (! File::exists($link)) {
            try {
                Artisan::call('storage:link');
            } catch (\Throwable) {
                // Symlink may require admin on Windows; run: php artisan storage:link
            }
        }
    }
}
