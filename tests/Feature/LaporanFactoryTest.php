<?php

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Laporan;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('state factory menghasilkan status dan indikator yang konsisten', function () {
    /** @var array<string, LaporanStatus> $cases */
    $cases = [
        'diperiksa' => LaporanStatus::Diperiksa,
        'temuan' => LaporanStatus::Temuan,
        'tindakLanjut' => LaporanStatus::TindakLanjut,
        'selesai' => LaporanStatus::Selesai,
    ];

    foreach ($cases as $state => $expected) {
        $laporan = Laporan::factory()->{$state}()->create();

        $hasil = [
            $laporan->kebersihan_sanitasi,
            $laporan->penyimpanan_bahan,
            $laporan->proses_pengolahan,
            $laporan->distribusi_makanan,
            $laporan->peralatan_fasilitas,
        ];

        expect($laporan->status)->toBe($expected)
            ->and($laporan->updated_by)->toBe($laporan->created_by)
            ->and(collect($hasil)->contains(HasilIndikator::TemuanKritis))->toBe($expected === LaporanStatus::Temuan)
            ->and(collect($hasil)->contains(HasilIndikator::PerluPerbaikan))->toBe($expected === LaporanStatus::TindakLanjut);
    }
});
