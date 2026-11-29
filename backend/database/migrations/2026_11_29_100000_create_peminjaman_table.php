<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('buku_id')->constrained('bukus')->restrictOnDelete();
            $table->dateTime('dipinjam_pada');
            $table->date('jatuh_tempo');
            // NULL = pinjaman masih aktif
            $table->dateTime('dikembalikan_pada')->nullable();

            // Berisi buku_id hanya selama pinjaman aktif, NULL setelah dikembalikan.
            // Unique mengabaikan NULL, jadi satu pengguna tidak bisa punya dua pinjaman
            // aktif untuk buku yang sama, tetapi riwayat pinjam ulang tetap boleh.
            $table->unsignedBigInteger('buku_aktif_id')->nullable()
                ->virtualAs('CASE WHEN dikembalikan_pada IS NULL THEN buku_id END');
            $table->unique(['user_id', 'buku_aktif_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
