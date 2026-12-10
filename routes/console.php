<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sauvegarde quotidienne automatisée (base MySQL + stockage privé) via spatie/laravel-backup
Schedule::command('backup:clean')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('02:00')->withoutOverlapping();

// Métriques Horizon pour supervision des queues PDF / Exports / OCR
Schedule::command('horizon:snapshot')->everyFiveMinutes();
