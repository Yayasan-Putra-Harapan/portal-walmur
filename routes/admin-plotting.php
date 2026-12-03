<?php

use App\Http\Controllers\Admin\PlottingAdminController;
use Illuminate\Support\Facades\Route;

// Dimuat dari routes/web.php. Hak superadmin diperiksa di controller lewat AdminUserPolicy,
// dan penolakan dicatat di audit log.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:admin', 'admin.aktif', 'throttle:30,1'])
    ->group(function () {
        Route::get('/plotting', [PlottingAdminController::class, 'index'])->name('plotting.index');
        Route::get('/plotting/tambah', [PlottingAdminController::class, 'tambah'])->name('plotting.tambah');
        Route::post('/plotting', [PlottingAdminController::class, 'store'])->name('plotting.store');

        Route::get('/plotting/{admin}/ubah', [PlottingAdminController::class, 'ubah'])
            ->whereUuid('admin')->name('plotting.ubah');
        Route::put('/plotting/{admin}', [PlottingAdminController::class, 'update'])
            ->whereUuid('admin')->name('plotting.update');
        Route::put('/plotting/{admin}/status', [PlottingAdminController::class, 'status'])
            ->whereUuid('admin')->name('plotting.status');
    });
