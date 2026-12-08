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
            'unit' => fake('id_ID')->company(),
            'status_kepegawaian' => fake()->randomElement(['pns', 'pppk', 'kontrak', 'lainnya']),
            'email' => fake()->unique()->safeEmail(),
            'telepon' => fake()->phoneNumber(),
            'tanggal_masuk' => fake()->dateTimeBetween('-5 years', 'today'),
            'foto' => null,
            'user_id' => null,
            'updated_by' => null,
        ];
    }
}
