<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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
                $key = str_replace(' ', '_', strtolower($row->indikator));
                $mapping[$key] = $row->hasil;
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
