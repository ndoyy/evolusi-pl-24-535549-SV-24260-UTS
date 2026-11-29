<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menguji aturan yang ditegakkan langsung oleh database (lihat erd.md). */
class PeminjamanSkemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_menolak_dua_pinjaman_aktif_untuk_buku_yang_sama(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create();

        Peminjaman::factory()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);

        $this->expectException(UniqueConstraintViolationException::class);
        Peminjaman::factory()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);
    }

    public function test_pinjam_ulang_setelah_dikembalikan_diizinkan(): void
    {
        $user = User::factory()->create();
        $buku = Buku::factory()->create();

        Peminjaman::factory()->dikembalikan()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);
        Peminjaman::factory()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);

        $this->assertSame(2, Peminjaman::where('user_id', $user->id)->count());
    }

    public function test_pengguna_berbeda_boleh_meminjam_buku_yang_sama(): void
    {
        $buku = Buku::factory()->create();

        Peminjaman::factory()->create(['buku_id' => $buku->id]);
        Peminjaman::factory()->create(['buku_id' => $buku->id]);

        $this->assertSame(2, Peminjaman::where('buku_id', $buku->id)->count());
    }

    public function test_foreign_key_menolak_buku_yang_tidak_ada(): void
    {
        $this->expectException(QueryException::class);
        Peminjaman::factory()->create(['buku_id' => 99999]);
    }
}
