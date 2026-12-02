<?php

use Illuminate\Http\Request;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', 'auth:wali']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
    $middleware->trustProxies(at: '*');
    $middleware->web(append: [HandleInertiaRequests::class]);

    // Area /admin memakai guard admin dan halaman masuknya sendiri.
    $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*')
        ? route('admin.masuk')
        : route('masuk'));

    $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*')
        ? route('admin.beranda')
        : route('beranda'));
    $middleware->alias([
        'admin.aktif' => \App\Http\Middleware\AdminAktif::class,]);
    $middleware->web(append: [
        \App\Http\Middleware\HeaderKeamanan::class,]);
})
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['nik', 'kode']);
    })->create();
