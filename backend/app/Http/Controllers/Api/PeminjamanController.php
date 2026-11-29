<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PeminjamanController extends Controller
{
    /** POST /api/buku/{buku}/pinjam */
    public function store(Request $request, Buku $buku): JsonResponse
    {
        $user = $request->user();

        try {
            $pinjaman = DB::transaction(function () use ($user, $buku) {
                // Kunci baris pengguna dan buku: dua permintaan bersamaan tidak boleh
                // sama-sama lolos batas 3 pinjaman atau sama-sama mengambil stok terakhir.
                User::whereKey($user->id)->lockForUpdate()->first();
                $bukuTerkunci = Buku::whereKey($buku->id)->lockForUpdate()->firstOrFail();

                $aktif = Peminjaman::where('user_id', $user->id)->whereNull('dikembalikan_pada');

                if ((clone $aktif)->count() >= Peminjaman::BATAS_AKTIF) {
                    throw ValidationException::withMessages([
                        'buku' => 'Batas '.Peminjaman::BATAS_AKTIF.' pinjaman aktif sudah tercapai.',
                    ]);
                }
                if ((clone $aktif)->where('buku_id', $buku->id)->exists()) {
                    abort(409, 'Anda masih meminjam buku ini.');
                }
                if ($bukuTerkunci->stok < 1) {
                    abort(409, 'Stok buku habis.');
                }

                $bukuTerkunci->decrement('stok');

                return Peminjaman::create([
                    'user_id' => $user->id,
                    'buku_id' => $buku->id,
                    'dipinjam_pada' => now(),
                    // Dihitung server; nilai dari klien tidak dipakai
                    'jatuh_tempo' => now()->addDays(Peminjaman::MASA_PINJAM_HARI)->toDateString(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Jaring pengaman terakhir dari unique (user_id, buku_aktif_id) di database
            abort(409, 'Anda masih meminjam buku ini.');
        }

        Log::info('Buku dipinjam', [
            'user_id' => $user->id,
            'aksi' => 'buku.pinjam',
            'buku_id' => $buku->id,
            'peminjaman_id' => $pinjaman->id,
        ]);

        return response()->json(['data' => $pinjaman->fresh('buku')], 201);
    }
}
