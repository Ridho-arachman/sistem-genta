<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, string> */
    private const INDIKATOR_TO_COLUMN = [
        'Kebersihan dan sanitasi' => 'kebersihan_sanitasi',
        'Penyimpanan bahan' => 'penyimpanan_bahan',
        'Proses pengolahan' => 'proses_pengolahan',
        'Distribusi makanan' => 'distribusi_makanan',
        'Peralatan dan fasilitas' => 'peralatan_fasilitas',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('laporan_hasil')) {
            return;
        }

        $hasilByLaporan = DB::table('laporan_hasil')
            ->select('laporan_id', 'indikator', 'hasil')
            ->get()
            ->groupBy('laporan_id');

        foreach ($hasilByLaporan as $laporanId => $rows) {
            $mapping = [];
            foreach ($rows as $row) {
                $column = self::INDIKATOR_TO_COLUMN[$row->indikator] ?? null;
                if ($column) {
                    // Nilai lama di laporan_hasil (diperiksa/temuan_sedang)
                    // dipetakan ke nilai baru untuk CREATE TABLE baru.
                    $mapping[$column] = match ($row->hasil) {
                        'diperiksa' => 'sesuai_standar',
                        'temuan_sedang' => 'perlu_perbaikan',
                        default => $row->hasil,
                    };
                }
            }

            if (empty($mapping)) {
                continue;
            }

            DB::table('laporans')
                ->where('id', $laporanId)
                ->update(array_merge([
                    'updated_at' => now(),
                ], $mapping));
        }
    }

    public function down(): void
    {
        // Tidak ada rollback data; data lama di laporan_hasil tetap ada hingga migration berikutnya.
    }
};
