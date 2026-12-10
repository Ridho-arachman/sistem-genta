<?php

namespace Database\Factories;

use App\Models\Room;
use App\Models\UnitOrganisasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitOrganisasi>
 */
class UnitOrganisasiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipe = fake()->randomElement(['pembina', 'pelaksana', 'pendukung']);

        return [
            'nama' => fake('id_ID')->company().' '.fake()->randomElement(['Divisi', 'Bagian', 'Seksi', 'Unit']),
            'tipe' => $tipe,
            'parent_id' => null,
            'urutan' => fake()->numberBetween(1, 100),
            'keterangan' => fake('id_ID')->sentence(),
            'room_id' => Room::ensureDefaultId(),
        ];
    }
}
