<?php

namespace Database\Factories;

use App\Models\Buku;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PeminjamanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'buku_id' => Buku::factory(),
            'dipinjam_pada' => now(),
            'jatuh_tempo' => now()->addDays(7)->toDateString(),
            'dikembalikan_pada' => null,
        ];
    }

    /** Pinjaman yang sudah dikembalikan. */
    public function dikembalikan(): static
    {
        return $this->state(fn () => ['dikembalikan_pada' => now()]);
    }
}
