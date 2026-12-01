<?php

use App\Http\Controllers\Admin\PenggunaAdminController;
use Illuminate\Support\Facades\Route;

// Dimuat dari routes/web.php (require di baris paling akhir).
// Hak admin yayasan diperiksa di controller lewat AdminUserPolicy, dan penolakan dicatat.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:admin', 'admin.aktif', 'throttle:30,1'])
    ->group(function () {
        Route::get('/pengguna-admin', [PenggunaAdminController::class, 'index'])
            ->name('pengguna.index');

        Route::get('/pengguna-admin/baru', [PenggunaAdminController::class, 'baru'])
            ->name('pengguna.baru');

        Route::post('/pengguna-admin', [PenggunaAdminController::class, 'store'])
            ->name('pengguna.store');

        Route::get('/pengguna-admin/{pengguna}/ubah', [PenggunaAdminController::class, 'ubah'])
            ->whereUuid('pengguna')
            ->name('pengguna.ubah');

        Route::put('/pengguna-admin/{pengguna}', [PenggunaAdminController::class, 'update'])
            ->whereUuid('pengguna')
            ->name('pengguna.update');

        Route::put('/pengguna-admin/{pengguna}/sandi', [PenggunaAdminController::class, 'aturSandi'])
            ->whereUuid('pengguna')
            ->name('pengguna.sandi');
    });