<?php

namespace App\Support;

/**
 * Penghitung metrik sederhana berformat teks Prometheus, tanpa paket tambahan.
 *
 * `php artisan serve` menjalankan tiap permintaan sebagai proses PHP terpisah, jadi
 * penghitung disimpan di satu berkas JSON dan dikunci (flock) saat ditulis agar
 * hitungan tidak saling menimpa.
 */
class Metrics
{
    /** Metrik yang dikenal beserta penjelasannya (muncul sebagai baris # HELP). */
    private const HELP = [
        'http_requests_total' => 'Jumlah permintaan HTTP yang diterima API.',
    ];

    public static function inc(string $name, array $labels = [], int $by = 1): void
    {
        $fp = fopen(config('metrics.path'), 'c+');

        if ($fp === false) {
            return; // metrik tidak boleh mengganggu layanan utama
        }

        try {
            flock($fp, LOCK_EX);

            $data = json_decode(stream_get_contents($fp) ?: '[]', true) ?: [];

            ksort($labels);
            $kunci = $name.'|'.json_encode($labels, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $data[$kunci] = ($data[$kunci] ?? 0) + $by;

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data));
            fflush($fp);
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /** Menghasilkan teks yang dibaca Prometheus pada GET /metrics. */
    public static function render(): string
    {
        $path = config('metrics.path');
        $data = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];

        $perNama = [];
        foreach ($data as $kunci => $nilai) {
            [$nama, $json] = explode('|', $kunci, 2);
            $perNama[$nama][] = [json_decode($json, true) ?: [], $nilai];
        }

        $keluaran = '';
        foreach (self::HELP as $nama => $bantuan) {
            $keluaran .= "# HELP {$nama} {$bantuan}\n# TYPE {$nama} counter\n";

            foreach ($perNama[$nama] ?? [] as [$labels, $nilai]) {
                $keluaran .= $nama.self::formatLabel($labels).' '.$nilai."\n";
            }
        }

        return $keluaran;
    }

    private static function formatLabel(array $labels): string
    {
        if ($labels === []) {
            return '';
        }

        $bagian = [];
        foreach ($labels as $k => $v) {
            $bagian[] = $k.'="'.str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], (string) $v).'"';
        }

        return '{'.implode(',', $bagian).'}';
    }
}