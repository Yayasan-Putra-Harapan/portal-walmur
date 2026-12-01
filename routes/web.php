<?php

use App\Http\Controllers\BerandaWaliController;
use App\Http\Controllers\Admin\BerandaAdminController;
use App\Http\Controllers\Admin\MasukAdminController;
use App\Http\Controllers\DataAnakController;
use App\Http\Controllers\HalamanAnakController;
use App\Http\Controllers\KeluhanController;
use App\Http\Controllers\MasukWaliController;
use App\Http\Controllers\WebhookHumasController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Landing', [
    'sesi' => ['wali' => auth('wali')->check(), 'admin' => auth('admin')->check()],
]))->name('landing');

Route::middleware('guest:wali')->group(function () {
    Route::get('/masuk', [MasukWaliController::class, 'formEmail'])->name('masuk');
    Route::post('/masuk/kode', [MasukWaliController::class, 'mintaKode'])->name('masuk.kode');
    Route::get('/masuk/verifikasi', [MasukWaliController::class, 'formVerifikasi'])->name('masuk.verifikasi');
    Route::post('/masuk/verifikasi', [MasukWaliController::class, 'verifikasi'])->name('masuk.verifikasi.kirim');
});

Route::middleware('auth:wali')->group(function () {
    Route::get('/beranda', BerandaWaliController::class)->name('beranda');
    Route::post('/keluar', [MasukWaliController::class, 'keluar'])->name('keluar');
    Route::get('/anak', [DataAnakController::class, 'index'])->name('anak.index');
    Route::post('/anak/tautkan', [DataAnakController::class, 'tautkan'])->name('anak.tautkan');
    Route::delete('/anak/{tautan}', [DataAnakController::class, 'lepas'])->name('anak.lepas');

    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/anak/{tautan}/ringkasan', [HalamanAnakController::class, 'ringkasan'])->name('anak.ringkasan');
        Route::get('/anak/{tautan}/akademik', [HalamanAnakController::class, 'akademik'])->name('anak.akademik');
        Route::get('/anak/{tautan}/spp', [HalamanAnakController::class, 'spp'])->name('anak.spp');
        Route::get('/anak/{tautan}/asrama', [HalamanAnakController::class, 'asrama'])->name('anak.asrama');
    });
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/masuk', [MasukAdminController::class, 'form'])->name('masuk');
        Route::post('/masuk', [MasukAdminController::class, 'masuk'])->name('masuk.kirim');
    });

    Route::middleware(['auth:admin','admin.aktif'])->group(function () {
        Route::get('/', BerandaAdminController::class)->name('beranda');
        Route::post('/keluar', [MasukAdminController::class, 'keluar'])->name('keluar');
    });
});

Route::middleware('auth:wali')->group(function () {
    Route::get('/keluhan', [KeluhanController::class, 'index'])
        ->name('keluhan.index');

    Route::get('/keluhan/baru', [KeluhanController::class, 'baru'])
        ->name('keluhan.baru');

    Route::post('/keluhan', [KeluhanController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('keluhan.store');

    Route::get('/keluhan/{tiket}', [KeluhanController::class, 'tampil'])
        ->whereUuid('tiket')
        ->name('keluhan.tampil');

    Route::post('/keluhan/{tiket}/pesan', [KeluhanController::class, 'balas'])
        ->whereUuid('tiket')
        ->middleware('throttle:20,1')
        ->name('keluhan.balas');

    Route::get('/keluhan/{tiket}/lampiran/{lampiran}', [KeluhanController::class, 'unduh'])
        ->whereUuid(['tiket', 'lampiran'])
        ->name('keluhan.lampiran');
});

// Dipanggil sistem Humas, bukan peramban: tanpa sesi, tanpa CSRF, diamankan HMAC
Route::post('/webhook/humas', WebhookHumasController::class)
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->middleware('throttle:60,1')
    ->name('webhook.humas');


    require __DIR__.'/admin-informasi.php';
    require __DIR__.'/informasi.php';
    require __DIR__.'/admin-pengguna.php';
