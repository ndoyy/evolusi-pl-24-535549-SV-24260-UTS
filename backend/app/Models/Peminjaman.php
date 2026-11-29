<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    use HasFactory;

    public const BATAS_AKTIF = 3;
    public const MASA_PINJAM_HARI = 7;

    // Nama tabel ditulis eksplisit: pluralisasi bawaan Laravel (bahasa Inggris)
    // akan mengubah "peminjaman" menjadi nama yang salah.
    protected $table = 'peminjaman';

    protected $fillable = [
        'user_id', 'buku_id', 'dipinjam_pada', 'jatuh_tempo', 'dikembalikan_pada',
    ];

    // Kolom turunan milik database, bukan bagian dari respons API
    protected $hidden = ['buku_aktif_id'];

    protected $casts = [
        'dipinjam_pada' => 'datetime',
        'jatuh_tempo' => 'date:Y-m-d',
        'dikembalikan_pada' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }
}
