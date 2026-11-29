<?php

namespace App\Http\Middleware;

use App\Support\Metrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CatatMetrik
{
    public function handle(Request $request, Closure $next): Response
    {
        $respons = $next($request);

        // /metrics dan /health dipanggil mesin (Prometheus dan healthcheck Docker),
        // bukan pengguna, jadi tidak dihitung sebagai lalu lintas aplikasi.
        if (! in_array($request->path(), ['metrics', 'health'], true)) {
            try {
                // Label memakai POLA route (/api/buku/{buku}), bukan alamat jadi (/api/buku/7),
                // supaya jumlah deret waktu tetap kecil dan terbatas.
                $route = $request->route()?->uri();

                Metrics::inc('http_requests_total', [
                    'method' => $request->method(),
                    'route' => $route ? '/'.$route : 'tidak_dikenal',
                    'status' => (string) $respons->getStatusCode(),
                ]);
            } catch (Throwable) {
                // Gagal mencatat metrik tidak boleh menggagalkan permintaan pengguna.
            }
        }

        return $respons;
    }
}