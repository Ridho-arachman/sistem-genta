<?php

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('database seeder creates linked demo data and can run again', function () {
    $this->seed();

    expect(Dapur::query()->count())->toBe(8)
        ->and(Cctv::query()->count())->toBe(24)
        ->and(User::query()->count())->toBe(6)
        ->and(Settings::query()->count())->toBe(6)
        ->and(Laporan::query()->count())->toBe(12)
        ->and(CctvAnomalyReport::query()->count())->toBe(4);

    $laporan = Laporan::query()->firstOrFail();
    expect($laporan->kebersihan_sanitasi)->not->toBeNull()
        ->and($laporan->penyimpanan_bahan)->not->toBeNull()
        ->and($laporan->proses_pengolahan)->not->toBeNull()
        ->and($laporan->distribusi_makanan)->not->toBeNull()
        ->and($laporan->peralatan_fasilitas)->not->toBeNull();

    $this->seed();

    expect(Dapur::query()->count())->toBe(8)
        ->and(Laporan::query()->count())->toBe(12)
        ->and(Laporan::query()->whereNotNull('kebersihan_sanitasi')->count())->toBe(12);
});
