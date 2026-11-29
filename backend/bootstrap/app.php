<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\MetricsController;
use App\Http\Middleware\CatatMetrik;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // /health dan /metrics sengaja dipasang di luar grup middleware web/api: tanpa sesi dan
        // tanpa token, supaya tetap menjawab saat basis data mati dan bisa dipanggil mesin
        // (healthcheck Docker dan Prometheus).
        then: function () {
            Route::get('/health', HealthController::class);
            Route::get('/metrics', MetricsController::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Menghitung setiap permintaan untuk metrik http_requests_total
        $middleware->append(CatatMetrik::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Validasi gagal (422): catat nama field yang bermasalah saja, TIDAK pernah nilainya
        // (nilai bisa berisi password atau data pribadi). Tidak mengembalikan respons,
        // jadi respons 422 bawaan Laravel tetap dipakai.
        $exceptions->render(function (ValidationException $e, Request $request) {
            Log::warning('Validasi permintaan gagal', [
                'user_id' => $request->user('sanctum')?->id,
                'aksi' => $request->method().' /'.$request->path(),
                'field_bermasalah' => array_keys($e->errors()),
                'sebab' => 'input tidak memenuhi aturan validasi',
            ]);
        });

        // Galat basis data: pesan bawaan Laravel memuat SQL beserta nilai parameternya
        // (misalnya email pada kueri login), jadi diganti dengan catatan yang aman.
        $exceptions->report(function (QueryException $e) {
            Log::error('Operasi basis data gagal', [
                'komponen' => 'database',
                'kode_sqlstate' => $e->errorInfo[0] ?? (string) $e->getCode(),
                'sebab' => 'koneksi atau kueri ke basis data gagal',
            ]);
        })->stop();
    })->create();