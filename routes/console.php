<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cadangan webhook Humas (blueprint bagian 8, langkah 5)
Schedule::command('humas:sinkron')->everyFiveMinutes()->withoutOverlapping();
// Minimisasi data: hapus kode masuk, percobaan NIK, dan audit yang melewati masa simpan
Schedule::command('portal:bersihkan')->dailyAt('02:15')->withoutOverlapping();

// Job antrean yang gagal total disimpan 7 hari untuk diperiksa, lalu dibuang
Schedule::command('queue:prune-failed --hours=168')->dailyAt('02:30');