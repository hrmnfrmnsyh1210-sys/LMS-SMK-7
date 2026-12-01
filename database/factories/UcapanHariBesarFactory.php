<?php

namespace Database\Factories;

use App\Models\UcapanHariBesar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UcapanHariBesar> */
class UcapanHariBesarFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'judul' => 'Selamat '.$this->faker->words(3, true),
            'keterangan' => $this->faker->sentence(),
            'gambar' => 'ucapan/contoh.jpg',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(3)->toDateString(),
            'aktif' => true,
            'urutan' => 0,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(['aktif' => false]);
    }

    public function terjadwal(): static
    {
        return $this->state([
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
        ]);
    }

    public function selesai(): static
    {
        return $this->state([
            'tanggal_mulai' => now()->subDays(5)->toDateString(),
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);
    }
}
