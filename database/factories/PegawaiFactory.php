<?php

namespace Database\Factories;

use App\Models\Pegawai;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pegawai>
 */
class PegawaiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake('id_ID')->name(),
            'nip' => fake()->unique()->numerify('##########'),
            'email' => fake()->unique()->safeEmail(),
            'jabatan' => fake()->randomElement(['Kepala Divisi', 'Staf', 'Analis', 'Koordinator']),
            'divisi' => fake()->randomElement(['humas', 'sdm', 'organisasi', 'mitra']),
            'unit_organisasi_id' => null,
            'status' => 'aktif',
            'created_by' => null,
            'updated_by' => null,
            'room_id' => Room::ensureDefaultId(),
        ];
    }
}
