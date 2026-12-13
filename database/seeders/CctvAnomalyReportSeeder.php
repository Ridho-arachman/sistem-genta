<?php

namespace Database\Seeders;

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class CctvAnomalyReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (CctvAnomalyReport::query()->exists()) {
            return;
        }

        $admin = User::query()->where('role', 'admin')->first();
        $cctvs = Cctv::query()->orderBy('nama')->get();

        if (! $admin || $cctvs->isEmpty()) {
            return;
        }

        // Kolom severity & status sudah di-drop (migrasi 2026_12_02); skema hanya: description, cctv_id, admin_id.
        /** @var array<int, array{description: string}> $reports */
        $reports = [
            ['description' => 'Gambar kamera area masak berkedip dan sinyal sering terputus.'],
            ['description' => 'Area gudang tertutup keranjang sehingga tidak terpantau.'],
            ['description' => 'Video kamera pintu masuk buram saat malam hari.'],
            ['description' => 'Kamera terputus setelah pemeliharaan jaringan.'],
            ['description' => 'Area distribusi terhalang tumpukan karung sehingga pandangan tertutup.'],
            ['description' => 'Kamera gudang mendeteksi pergerakan di luar jam operasional.'],
        ];

        foreach ($reports as $index => $report) {
            CctvAnomalyReport::query()->create(array_merge($report, [
                'cctv_id' => $cctvs[$index % $cctvs->count()]->id,
                'admin_id' => $admin->id,
            ]));
        }
    }
}
