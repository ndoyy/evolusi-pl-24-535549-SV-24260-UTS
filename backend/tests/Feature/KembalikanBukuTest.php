<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Pengembalian dan daftar pinjaman — AC-5, AC-6, AC-7, AC-9 (lihat PRD.md). */
class KembalikanBukuTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_token_ditolak_401(): void // AC-9
    {
        $this->getJson('/api/peminjaman')->assertStatus(401);
        $this->postJson('/api/peminjaman/1/kembali')->assertStatus(401);
    }

    public function test_kembalikan_menambah_stok_dan_kedua_kali_ditolak_409(): void // AC-5
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 1]);
        $pinjaman = Peminjaman::factory()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);

        $this->postJson("/api/peminjaman/{$pinjaman->id}/kembali")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $pinjaman->id);

        $this->assertNotNull($pinjaman->fresh()->dikembalikan_pada);
        $this->assertSame(2, $buku->fresh()->stok);

        $this->postJson("/api/peminjaman/{$pinjaman->id}/kembali")->assertStatus(409);
        $this->assertSame(2, $buku->fresh()->stok); // tidak bertambah dua kali
    }

    public function test_tidak_boleh_mengembalikan_pinjaman_orang_lain_403(): void // AC-6
    {
        Sanctum::actingAs(User::factory()->create());
        $buku = Buku::factory()->create(['stok' => 1]);
        $milikOrang = Peminjaman::factory()->create(['buku_id' => $buku->id]);

        $this->postJson("/api/peminjaman/{$milikOrang->id}/kembali")->assertStatus(403);

        $this->assertNull($milikOrang->fresh()->dikembalikan_pada);
        $this->assertSame(1, $buku->fresh()->stok);
    }

    public function test_daftar_hanya_memuat_pinjaman_milik_sendiri(): void // AC-6
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        Peminjaman::factory()->count(2)->create(['user_id' => $user->id]);
        Peminjaman::factory()->count(3)->create(); // milik orang lain

        $this->getJson('/api/peminjaman')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'jatuh_tempo', 'dikembalikan_pada', 'buku' => ['id', 'judul']]]]);
    }

    public function test_pinjaman_yang_dikembalikan_tidak_dihitung_batas_3(): void // AC-7
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $aktif = Peminjaman::factory()->count(3)->create(['user_id' => $user->id]);
        $buku = Buku::factory()->create(['stok' => 5]);

        $this->postJson("/api/buku/{$buku->id}/pinjam")->assertStatus(422); // penuh

        $this->postJson("/api/peminjaman/{$aktif->first()->id}/kembali")->assertStatus(200);

        $this->postJson("/api/buku/{$buku->id}/pinjam")->assertStatus(201); // ada slot lagi
    }
}
