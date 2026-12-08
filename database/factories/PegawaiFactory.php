<?php

namespace Database\Factories;

use App\Models\Pegawai;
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
            'nip' => fake()->unique()->numerify('############'),
            'jabatan' => fake('id_ID')->jobTitle(),
            'created_by' => null,
            'updated_by' => null,
        ];
    }
}
