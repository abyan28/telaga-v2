<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tugas terjadwal (arsi 3). Cron yang menjalankan schedule:run dipasang di Task 1.5 dan 10.3.
Schedule::command('telaga:hapus-tautan-kedaluwarsa')->daily();
