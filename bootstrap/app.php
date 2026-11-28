<?php

use App\Http\Middleware\BatasSesi;
use App\Http\Middleware\CatatAktifTerakhir;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PastikanAkunSiapDipakai;
use App\Http\Middleware\TerapkanHsts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // WSTG-INPV-17 (F-02): batasi header Host hanya ke domain aplikasi yang sah agar URL absolut tidak bisa diracuni.
        $middleware->trustHosts(at: fn () => array_values(array_unique(array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            'localhost',
            '127.0.0.1',
        ]))), subdomains: false);
        $middleware->append([TerapkanHsts::class, HeaderKeamanan::class]);
        $middleware->web(append: [BatasSesi::class, PastikanAkunSiapDipakai::class, CatatAktifTerakhir::class]);
        $middleware->validateCsrfTokens(except: ['telegram/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
