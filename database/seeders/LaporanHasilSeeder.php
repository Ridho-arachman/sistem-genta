<?php

namespace Database\Seeders;

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Laporan;
use Illuminate\Database\Seeder;

class LaporanHasilSeeder extends Seeder
{
    /** @var array<int, string> */
    private const INDIKATOR_COLUMNS = [
        'kebersihan_sanitasi',
        'penyimpanan_bahan',
        'proses_pengolahan',
        'distribusi_makanan',
        'peralatan_fasilitas',
    ];

    /** @var array<string, array<int, string>> */
    private const HASIL_BY_STATUS = [
        LaporanStatus::Diperiksa->value => [
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::PerluPerbaikan->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
        ],
        LaporanStatus::Temuan->value => [
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::TemuanKritis->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
        ],
        LaporanStatus::TindakLanjut->value => [
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::PerluPerbaikan->value,
            HasilIndikator::PerluPerbaikan->value,
            HasilIndikator::SesuaiStandar->value,
        ],
        LaporanStatus::Selesai->value => [
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Lewat jika laporan sudah punya data indikator (sudah di-backfill migration).
        $sample = Laporan::whereNotNull('kebersihan_sanitasi')->first();
        if ($sample) {
            return;
        }

        foreach (Laporan::query()->get() as $laporan) {
            $hasil = self::HASIL_BY_STATUS[$laporan->status->value] ?? self::HASIL_BY_STATUS[LaporanStatus::Diperiksa->value];

            foreach (self::INDIKATOR_COLUMNS as $index => $column) {
                $laporan->{$column} = $hasil[$index] ?? HasilIndikator::SesuaiStandar->value;
            }

            $laporan->save();
        }
    }
}
