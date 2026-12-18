<?php

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\User;
use App\Services\CctvDamageTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->dapur = Dapur::factory()->create();
    $this->cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);
    $this->tracker = app(CctvDamageTracker::class);
});

test('recordOffline membuat entri otomatis tanpa admin dan dedupe selama terbuka', function () {
    $first = $this->tracker->recordOffline($this->cctv);

    expect($first->auto_detected)->toBeTrue()
        ->and($first->admin_id)->toBeNull()
        ->and($first->resolved_at)->toBeNull()
        ->and($first->cctv_id)->toBe($this->cctv->id);

    // Panggilan kedua saat entri masih terbuka: dedupe, tidak buat duplikat.
    $second = $this->tracker->recordOffline($this->cctv);

    expect((string) $second->id)->toBe((string) $first->id)
        ->and(CctvAnomalyReport::where('cctv_id', $this->cctv->id)->where('auto_detected', true)->count())->toBe(1);
});

test('resolveOffline menandai entri terbuka selesai; panggilan ulang tidak mengubah apa-apa', function () {
    $report = $this->tracker->recordOffline($this->cctv);

    expect($this->tracker->resolveOffline($this->cctv))->toBe(1)
        ->and($report->fresh()->resolved_at)->not->toBeNull();

    // Tidak ada entri terbuka lagi → 0, resolved_at tidak ditimpa.
    $resolvedAt = $report->fresh()->resolved_at;
    expect($this->tracker->resolveOffline($this->cctv))->toBe(0)
        ->and($report->fresh()->resolved_at->toDateTimeString())->toBe($resolvedAt->toDateTimeString());
});

test('episode kerusakan baru setelah resolve membuat entri baru', function () {
    $first = $this->tracker->recordOffline($this->cctv);
    $this->tracker->resolveOffline($this->cctv);

    $second = $this->tracker->recordOffline($this->cctv);

    expect((string) $second->id)->not->toBe((string) $first->id)
        ->and($second->resolved_at)->toBeNull()
        ->and($first->fresh()->resolved_at)->not->toBeNull();
});

test('entri manual admin tidak pernah disentuh tracker', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $manual = CctvAnomalyReport::create([
        'cctv_id' => $this->cctv->id,
        'admin_id' => $admin->id,
        'description' => 'Laporan manual admin: kabel lepas.',
    ]);

    // recordOffline menambah entri otomatis terpisah; manual tetap utuh.
    $auto = $this->tracker->recordOffline($this->cctv);
    expect($auto->id)->not->toBe($manual->id)
        ->and($manual->fresh()->auto_detected)->toBeFalse();

    // resolveOffline hanya menyentuh entri otomatis, bukan manual.
    $this->tracker->resolveOffline($this->cctv);
    expect($manual->fresh()->resolved_at)->toBeNull()
        ->and($auto->fresh()->resolved_at)->not->toBeNull();
});
