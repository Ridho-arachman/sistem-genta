<?php

namespace Database\Factories;

use App\Models\Dapur;
use App\Models\Pegawai;
use App\Models\PegawaiDapur;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PegawaiDapur>
 */
class PegawaiDapurFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pegawai_id' => Pegawai::factory(),
            'dapur_id' => Dapur::factory(),
            'created_by' => null,
            'updated_by' => null,
            'room_id' => Room::ensureDefaultId(),
        ];
    }
}
