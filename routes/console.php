<?php

use App\Console\Commands\SyncMainSiteProducts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sync products from main site daily at 02:00 AM
Schedule::command(SyncMainSiteProducts::class)->dailyAt('02:00');
