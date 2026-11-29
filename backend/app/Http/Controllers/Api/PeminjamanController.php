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

    /** GET /api/peminjaman — hanya pinjaman milik pengguna yang login */
    public function index(Request $request): JsonResponse
    {
        $data = Peminjaman::with('buku:id,judul,isbn,stok')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get();

        return response()->json(['data' => $data], 200);
    }

    /** POST /api/peminjaman/{peminjaman}/kembali */
    public function kembali(Request $request, Peminjaman $peminjaman): JsonResponse
    {
        abort_if($peminjaman->user_id !== $request->user()->id, 403, 'Pinjaman ini bukan milik Anda.');

        DB::transaction(function () use ($peminjaman) {
            // Baca ulang dengan kunci: dua klik "Kembalikan" bersamaan tidak menambah stok dua kali
            $p = Peminjaman::whereKey($peminjaman->id)->lockForUpdate()->firstOrFail();

            if ($p->dikembalikan_pada !== null) {
                abort(409, 'Buku sudah dikembalikan.');
            }

            $p->update(['dikembalikan_pada' => now()]);
            Buku::whereKey($p->buku_id)->increment('stok');
        });

        Log::info('Buku dikembalikan', [
            'user_id' => $request->user()->id,
            'aksi' => 'buku.kembali',
            'buku_id' => $peminjaman->buku_id,
            'peminjaman_id' => $peminjaman->id,
        ]);

        return response()->json(['data' => $peminjaman->fresh('buku')], 200);
    }
}
