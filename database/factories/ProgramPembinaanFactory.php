<?php

namespace Database\Factories;

use App\Models\ProgramPembinaan;
use App\Models\Room;
use App\Models\UnitOrganisasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProgramPembinaan>
 */
class ProgramPembinaanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $mulai = fake()->dateTimeBetween('-1 year', '+6 months');
        $selesai = fake()->dateTimeBetween($mulai, '+2 years');

        return [
            'nama' => 'Program Pembinaan '.fake('id_ID')->word(),
            'unit_id' => UnitOrganisasi::factory(),
            'pembina' => fake('id_ID')->name(),
            'periode_mulai' => $mulai,
            'periode_selesai' => $selesai,
            'deskripsi' => fake('id_ID')->paragraph(),
            'status' => fake()->randomElement(['draft', 'berjalan', 'selesai']),
            'target_sasaran' => fake()->numberBetween(1, 100),
            'room_id' => Room::ensureDefaultId(),
        ];
    }
}
