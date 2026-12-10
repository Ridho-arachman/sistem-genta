<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Room default untuk Unit MBG Banten (selalu aktif).
        Room::query()->firstOrCreate(
            ['kode' => 'unit-mbg'],
            [
                'nama' => 'Unit MBG Banten',
                'tipe' => 'unit_usaha',
                'parent_id' => null,
                'is_active' => true,
                'created_by' => null,
                'updated_by' => null,
            ],
        );

        // Room-unit lain (nonaktif dulu, diaktifkan pada fase berikutnya).
        $otherRooms = [
            ['kode' => 'unit-pertanian', 'nama' => 'Unit Pertanian', 'tipe' => 'unit_usaha'],
            ['kode' => 'unit-peternakan', 'nama' => 'Unit Peternakan', 'tipe' => 'unit_usaha'],
            ['kode' => 'cabang-serang', 'nama' => 'Cabang Serang', 'tipe' => 'cabang'],
            ['kode' => 'cabang-pandeglang', 'nama' => 'Cabang Pandeglang', 'tipe' => 'cabang'],
        ];

        foreach ($otherRooms as $roomData) {
            Room::query()->firstOrCreate(
                ['kode' => $roomData['kode']],
                array_merge($roomData, [
                    'parent_id' => null,
                    'is_active' => false,
                    'created_by' => null,
                    'updated_by' => null,
                ]),
            );
        }

        $this->command->info('Rooms seeded successfully!');
    }
}
