<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Isi room_id baris data lama (yang dibuat sebelum room ada) ke room default
 * (unit-mbg). Dijalankan paling akhir di DatabaseSeeder.
 */
class RoomBackfillSeeder extends Seeder
{
    /** Tabel data yang punya kolom room_id. */
    const TABLES = [
        'beritas',
        'pegawais',
        'dapurs',
        'unit_organisasi',
        'laporans',
        'cctvs',
        'cctv_anomaly_reports',
        'program_pembinaan',
        'pegawai_dapur',
    ];

    public function run(): void
    {
        $roomId = Room::ensureDefaultId();

        if (! $roomId) {
            $this->command?->warn('Tidak ada room untuk backfill room_id.');

            return;
        }

        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'room_id')) {
                continue;
            }

            DB::table($table)->whereNull('room_id')->update([
                'room_id' => $roomId,
                'updated_at' => now(),
            ]);
        }

        $this->command?->info('room_id backfilled to default room.');
    }
}
