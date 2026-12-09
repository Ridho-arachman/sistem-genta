<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<string, string> */
    private const COLUMN_MAP = [
        'kebersihan_sanitasi' => 'laporans_kebersihan_sanitasi_check',
        'penyimpanan_bahan' => 'laporans_penyimpanan_bahan_check',
        'proses_pengolahan' => 'laporans_proses_pengolahan_check',
        'distribusi_makanan' => 'laporans_distribusi_makanan_check',
        'peralatan_fasilitas' => 'laporans_peralatan_fasilitas_check',
    ];

    /** @var array<string, string> */
    private const VALUE_MAP = [
        'diperiksa' => 'sesuai_standar',
        'temuan_sedang' => 'perlu_perbaikan',
    ];

    /** @var string */
    private const NEW_VALUES = "'sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'";

    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        foreach (self::COLUMN_MAP as $column => $constraint) {
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE laporans DROP CONSTRAINT IF EXISTS {$constraint};");
            }

            foreach (self::VALUE_MAP as $oldValue => $newValue) {
                DB::table('laporans')->where($column, $oldValue)->update([$column => $newValue]);
            }

            if ($driver === 'pgsql') {
                DB::statement("
                    ALTER TABLE laporans ADD CONSTRAINT {$constraint}
                    CHECK ({$column} IN (".self::NEW_VALUES.'))
                ');
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        foreach (self::COLUMN_MAP as $column => $constraint) {
            foreach (array_flip(self::VALUE_MAP) as $newValue => $oldValue) {
                DB::table('laporans')->where($column, $newValue)->update([$column => $oldValue]);
            }

            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE laporans DROP CONSTRAINT IF EXISTS {$constraint};");
            }
        }
    }
};
