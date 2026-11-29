<?php

return [
    // Berkas penyimpan penghitung metrik. Folder storage/framework sudah ada dan dapat ditulis.
    'path' => env('METRICS_FILE', storage_path('framework/metrics.json')),
];