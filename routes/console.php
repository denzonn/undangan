<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup harian (butuh `php artisan schedule:run` tiap menit; lihat docs/deployment.md).
Schedule::command('undangan:backup')->dailyAt('02:00');
