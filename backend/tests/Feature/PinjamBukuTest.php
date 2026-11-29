<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** POST /api/buku/{buku}/pinjam — AC-1, AC-2, AC-3, AC-4, AC-9 (lihat PRD.md). */
class PinjamBukuTest extends TestCase
{
    use RefreshDatabase;

    public function test_tanpa_token_ditolak_401(): void // AC-9
    {
        $buku = Buku::factory()->create();

        $this->postJson("/api/buku/{$buku->id}/pinjam")->assertStatus(401);
    }

    public function test_pinjaman_aktif_ke_4_ditolak_422(): void // AC-1
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        Peminjaman::factory()->count(3)->create(['user_id' => $user->id]);
        $buku = Buku::factory()->create(['stok' => 5]);

        $this->postJson("/api/buku/{$buku->id}/pinjam")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['buku']);

        $this->assertSame(3, Peminjaman::count());
        $this->assertSame(5, $buku->fresh()->stok);
    }

    public function test_stok_habis_ditolak_409(): void // AC-2
    {
        Sanctum::actingAs(User::factory()->create());
        $buku = Buku::factory()->create(['stok' => 0]);

        $this->postJson("/api/buku/{$buku->id}/pinjam")->assertStatus(409);

        $this->assertSame(0, Peminjaman::count());
    }

    public function test_pinjam_berhasil_201_stok_turun_dan_jatuh_tempo_7_hari(): void // AC-3
    {
        Carbon::setTestNow('2026-11-29 10:00:00');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 2]);

        // jatuh_tempo dari klien harus diabaikan
        $this->postJson("/api/buku/{$buku->id}/pinjam", ['jatuh_tempo' => '2099-01-01'])
            ->assertStatus(201)
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.buku_id', $buku->id)
            ->assertJsonPath('data.jatuh_tempo', '2026-12-06')
            ->assertJsonPath('data.dikembalikan_pada', null);

        $this->assertSame(1, $buku->fresh()->stok);
        $this->assertDatabaseHas('peminjaman', ['user_id' => $user->id, 'buku_id' => $buku->id]);
    }

    public function test_buku_yang_masih_dipinjam_sendiri_ditolak_409(): void // AC-4
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $buku = Buku::factory()->create(['stok' => 5]);
        Peminjaman::factory()->create(['user_id' => $user->id, 'buku_id' => $buku->id]);

        $this->postJson("/api/buku/{$buku->id}/pinjam")->assertStatus(409);

        $this->assertSame(1, Peminjaman::count());
        $this->assertSame(5, $buku->fresh()->stok);
    }

    public function test_pengguna_lain_boleh_meminjam_buku_yang_sama(): void // AC-4
    {
        $buku = Buku::factory()->create(['stok' => 5]);
        Peminjaman::factory()->create(['buku_id' => $buku->id]); // dipinjam orang lain
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/buku/{$buku->id}/pinjam")->assertStatus(201);
    }

    public function test_buku_tidak_ditemukan_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/buku/9999/pinjam')->assertStatus(404);
    }
}
