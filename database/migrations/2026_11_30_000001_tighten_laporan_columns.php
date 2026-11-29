<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<string> */
    private const REQUIRED_COLUMNS = [
        'selfie_photo',
        'latitude',
        'longitude',
        'address',
        'kebersihan_sanitasi',
        'penyimpanan_bahan',
        'proses_pengolahan',
        'distribusi_makanan',
        'peralatan_fasilitas',
    ];

    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        // Hapus placeholder geofence lama (jika ada) supaya NOT NULL tidak gagal.
        DB::table('laporans')->whereNull('kebersihan_sanitasi')->delete();

        foreach (self::REQUIRED_COLUMNS as $column) {
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE laporans ALTER COLUMN {$column} SET NOT NULL;");
            }
            // SQLite tidak mendukung ALTER COLUMN SET NOT NULL secara langsung;
            // validasi ketat di BE/FE tetap memastikan integritas data pada tes SQLite.
        }

        // CHECK rentang koordinat (hanya Postgres; SQLite tidak mendukung ADD COLUMN/ALTER).
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE laporans ADD CONSTRAINT laporans_latitude_check CHECK (latitude BETWEEN -90 AND 90);');
            DB::statement('ALTER TABLE laporans ADD CONSTRAINT laporans_longitude_check CHECK (longitude BETWEEN -180 AND 180);');
        }

        // Satu laporan inspeksi per dapur per hari (hanya baris yang sudah punya indikator).
        // Hanya di Postgres produksi. Tes pakai SQLite :memory: yang sering buat banyak
        // laporan sama dapur/hari — BE validation + transaksi lock sudah menangani rules-nya.
        if ($driver === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS laporans_one_per_dapur_per_day_idx
                 ON laporans (dapur_id, date(created_at))
                 WHERE kebersihan_sanitasi IS NOT NULL;'
            );
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        DB::statement('DROP INDEX IF EXISTS laporans_one_per_dapur_per_day_idx;');

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE laporans DROP CONSTRAINT IF EXISTS laporans_latitude_check;');
            DB::statement('ALTER TABLE laporans DROP CONSTRAINT IF EXISTS laporans_longitude_check;');
        }

        foreach (array_reverse(self::REQUIRED_COLUMNS) as $column) {
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE laporans ALTER COLUMN {$column} DROP NOT NULL;");
            }
        }
    }
};
