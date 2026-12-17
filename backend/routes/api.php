<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BukuController;
use App\Http\Controllers\Api\PeminjamanController;
use Illuminate\Support\Facades\Route;

// Satu-satunya endpoint publik
Route::post('/login', [AuthController::class, 'login']);

// Semua endpoint lain wajib token (Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('buku', BukuController::class);
    Route::post('/buku/{buku}/pinjam', [PeminjamanController::class, 'store']);
    Route::get('/peminjaman', [PeminjamanController::class, 'index']);
    Route::post('/peminjaman/{peminjaman}/kembali', [PeminjamanController::class, 'kembali']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});