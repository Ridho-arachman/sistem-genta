<?php

use App\Models\Room;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tabel room-scoped yang punya kolom room_id nullable (mirror RoomBackfillSeeder). */
    private const ROOM_SCOPED_TABLES = [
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

    /**
     * Backfill satu kali: baris lama (room_id NULL) dipindahkan ke room default
     * unit-mbg, dan user tanpa active_room_id diarahkan ke room yang sama.
     * Idempoten: hanya baris NULL yang disentuh, aman dijalankan ulang.
     * Database tanpa data lama (instalasi baru) tidak dibuatkan room.
     */
    public function up(): void
    {
        if (! Schema::hasTable('rooms') || ! Schema::hasTable('users')) {
            return;
        }

        $tables = array_filter(self::ROOM_SCOPED_TABLES, fn (string $table) => Schema::hasColumn($table, 'room_id'));

        $pending = DB::table('users')->whereNull('active_room_id')->count();

        foreach ($tables as $table) {
            $pending += DB::table($table)->whereNull('room_id')->count();
        }

        if ($pending === 0) {
            return;
        }

        // Room default dibuat kalau belum ada (pola RoomSeeder).
        $room = Room::query()->firstOrCreate(
            ['kode' => 'unit-mbg'],
            [
                'nama' => 'Unit MBG Banten',
                'tipe' => 'unit_usaha',
                'is_active' => true,
            ],
        );

        foreach ($tables as $table) {
            DB::table($table)->whereNull('room_id')->update([
                'room_id' => $room->id,
                'updated_at' => now(),
            ]);
        }

        DB::table('users')->whereNull('active_room_id')->update([
            'active_room_id' => $room->id,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Backfill data: tidak ada rollback, baris lama tidak bisa dipisah lagi.
    }
};
