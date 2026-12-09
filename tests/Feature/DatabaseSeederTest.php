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
        ->and(Cctv::query()->count())->toBe(40)
        ->and(User::query()->count())->toBe(6)
        ->and(Settings::query()->count())->toBe(6)
        ->and(Laporan::query()->count())->toBe(16)
        ->and(CctvAnomalyReport::query()->count())->toBe(6);

    $laporan = Laporan::query()->firstOrFail();
    expect($laporan->selfie_photo)->not->toBeNull()
        ->and($laporan->kebersihan_sanitasi)->not->toBeNull()
        ->and($laporan->penyimpanan_bahan)->not->toBeNull()
        ->and($laporan->proses_pengolahan)->not->toBeNull()
        ->and($laporan->distribusi_makanan)->not->toBeNull()
        ->and($laporan->peralatan_fasilitas)->not->toBeNull();

    // Setiap pengawas hanya ditugaskan dapur di satu kabupaten/kota yang sama.
    foreach (User::query()->where('role', 'pengawas')->with('dapurs')->get() as $pengawas) {
        $kabupaten = $pengawas->kabupaten_kota;
        expect($kabupaten)->not->toBeNull();
        foreach ($pengawas->dapurs as $dapur) {
            expect($dapur->kabupaten_kota)->toBe($kabupaten);
        }
    }

    $this->seed();

    expect(Dapur::query()->count())->toBe(8)
        ->and(Cctv::query()->count())->toBe(40)
        ->and(User::query()->count())->toBe(6)
        ->and(Laporan::query()->count())->toBe(16)
        ->and(CctvAnomalyReport::query()->count())->toBe(6)
        ->and(Laporan::query()->whereNotNull('kebersihan_sanitasi')->count())->toBe(16);
});

test('laporan hasil seed memakai pembuat yang ditugaskan ke dapur serta status bervariasi', function () {
    $this->seed();

    foreach (Laporan::query()->with('dapur', 'createdBy.dapurs')->get() as $laporan) {
        expect($laporan->created_by)->not->toBeNull()
            ->and($laporan->address)->toBe($laporan->dapur->alamat)
            ->and($laporan->createdBy->dapurs->pluck('id')->contains($laporan->dapur_id))->toBeTrue();
    }

    expect(Laporan::query()->distinct()->pluck('status'))
        ->toHaveCount(4);
});
