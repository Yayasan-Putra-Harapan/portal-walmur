<?php

use App\Http\Controllers\Admin\RekapController;
use Illuminate\Support\Facades\Route;

// Dimuat dari routes/web.php (require di baris paling akhir).
// Hanya admin yayasan dan admin jenjang; superadmin dialihkan oleh admin.aktif.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:admin', 'admin.aktif', 'throttle:30,1'])
    ->group(function () {
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/unduh', [RekapController::class, 'unduh'])->name('rekap.unduh');
    });
