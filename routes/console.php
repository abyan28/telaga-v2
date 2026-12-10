<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tugas terjadwal (arsi 3). Satu cron di hosting menjalankan `php artisan schedule:run` setiap menit (dipasang di Task P.3).
// Pekerja antrean: mengerjakan email penting lebih dulu, lalu PDF rapor kelas (`cetak`), berhenti saat antrean kosong atau setelah 50 detik,
// tidak tumpang tindih dengan pekerja menit sebelumnya, dan berjalan di latar belakang agar tugas lain tidak menunggu.
Schedule::command('queue:work --queue=penting,cetak,massal --stop-when-empty --max-time=50 --sleep=1')
    ->name('pekerja-antrean')
    ->everyMinute()
    ->withoutOverlapping(15)
    ->runInBackground();

Schedule::command('telaga:hapus-tautan-kedaluwarsa')->daily();
Schedule::command('telaga:hapus-pdf-rapor')->hourly();
Schedule::command('telaga:hapus-notifikasi-lama')->daily();
Schedule::command('telaga:tutup-periode-ppdb')->dailyAt('00:10');
Schedule::command('telaga:buat-spp')->dailyAt('00:30');
Schedule::command('telaga:nonaktifkan-wali-otomatis')->daily();
Schedule::command('telaga:ingatkan-aktivasi-tahun-ajaran')->dailyAt('07:00');
Schedule::command('telaga:kabari-rapor')->dailyAt('06:00');
// Jam pulang resmi berbeda tiap hari, jadi pengingat absen pulang diperiksa tiap 15 menit dan hanya mengirim sekali per hari.
Schedule::command('telaga:ingatkan-absen-pulang')->everyFifteenMinutes();
