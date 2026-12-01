<?php

use App\Http\Controllers\Admin\InformasiController as AdminInformasiController;
use Illuminate\Support\Facades\Route;

// Dimuat dari routes/web.php (require di baris paling akhir).
// Tamu dan wali yang membuka alamat ini dialihkan ke /admin/masuk.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:admin', 'admin.aktif'])
    ->group(function () {
        Route::get('/informasi', [AdminInformasiController::class, 'index'])
            ->name('informasi.index');

        Route::get('/informasi/baru', [AdminInformasiController::class, 'baru'])
            ->name('informasi.baru');

        Route::post('/informasi', [AdminInformasiController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('informasi.store');

        Route::get('/informasi/{informasi}/ubah', [AdminInformasiController::class, 'ubah'])
            ->whereUuid('informasi')
            ->name('informasi.ubah');

        Route::put('/informasi/{informasi}', [AdminInformasiController::class, 'update'])
            ->whereUuid('informasi')
            ->middleware('throttle:30,1')
            ->name('informasi.update');

        Route::delete('/informasi/{informasi}', [AdminInformasiController::class, 'hapus'])
            ->whereUuid('informasi')
            ->name('informasi.hapus');

        Route::get('/informasi/{informasi}/berkas/{berkas}', [AdminInformasiController::class, 'unduh'])
            ->whereUuid(['informasi', 'berkas'])
            ->name('informasi.berkas');
    });