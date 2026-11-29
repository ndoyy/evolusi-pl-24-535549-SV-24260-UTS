<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** AC-8 (lihat PRD.md). */
class HapusBukuBerpinjamanTest extends TestCase
{
    use RefreshDatabase;

    public function test_buku_yang_pernah_dipinjam_tidak_bisa_dihapus_409(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $buku = Buku::factory()->create();
        Peminjaman::factory()->dikembalikan()->create(['buku_id' => $buku->id]); // riwayat lama pun cukup

        $this->deleteJson("/api/buku/{$buku->id}")->assertStatus(409);

        $this->assertDatabaseHas('bukus', ['id' => $buku->id]);
    }

    public function test_buku_yang_tidak_pernah_dipinjam_tetap_bisa_dihapus_200(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $buku = Buku::factory()->create();

        $this->deleteJson("/api/buku/{$buku->id}")->assertStatus(200);

        $this->assertDatabaseMissing('bukus', ['id' => $buku->id]);
    }
}
