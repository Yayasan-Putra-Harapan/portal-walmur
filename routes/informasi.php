<?php

use App\Http\Controllers\InformasiController;
use Illuminate\Support\Facades\Route;

// Dimuat dari routes/web.php (require di baris paling akhir).
Route::middleware(['auth:wali', 'throttle:60,1'])->group(function () {
    Route::get('/informasi', [InformasiController::class, 'index'])
        ->name('informasi.index');

    Route::get('/informasi/{informasi}', [InformasiController::class, 'tampil'])
        ->whereUuid('informasi')
        ->name('informasi.tampil');

    Route::get('/informasi/{informasi}/berkas/{berkas}', [InformasiController::class, 'unduh'])
        ->whereUuid(['informasi', 'berkas'])
        ->name('informasi.berkas');
});