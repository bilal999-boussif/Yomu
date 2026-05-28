<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('yomu:prefetch-search')->dailyAt('03:00');
Schedule::command('yomu:prefetch-home')->dailyAt('03:15');
