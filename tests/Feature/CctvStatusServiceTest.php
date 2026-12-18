<?php

use App\Jobs\CctvDapurAlertJob;
use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Services\CctvStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->dapur = Dapur::factory()->create();
    $this->service = app(CctvStatusService::class);
});

test('tiga kegagalan berurutan baru transisi ke offline dan alert terkirim sekali', function () {
    Queue::fake();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    expect($this->service->applyFailure($cctv, 'probe'))->toBeNull()
        ->and($this->service->applyFailure($cctv, 'probe'))->toBeNull();

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(2);

    Queue::assertNothingPushed();

    expect($this->service->applyFailure($cctv, 'probe'))->toBe('offline');

    expect($cctv->fresh()->status)->toBe('offline')
        ->and($cctv->fresh()->status_changed_at)->not->toBeNull();

    // Alert agregat per dapur (bukan per kamera) + entri kerusakan otomatis.
    Queue::assertPushed(CctvDapurAlertJob::class, 1);
    expect(CctvAnomalyReport::where('cctv_id', $cctv->id)->where('auto_detected', true)->count())->toBe(1);

    // Failure berikutnya saat sudah offline: tanpa transisi/alert/entri baru.
    expect($this->service->applyFailure($cctv->fresh(), 'probe'))->toBeNull();

    Queue::assertPushed(CctvDapurAlertJob::class, 1);
    expect(CctvAnomalyReport::where('cctv_id', $cctv->id)->where('auto_detected', true)->count())->toBe(1);
});

test('kesuksesan mereset strike kegagalan sehingga flapping tidak mencapai ambang', function () {
    Queue::fake();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    $this->service->applyFailure($cctv, 'probe');
    $this->service->applyFailure($cctv, 'probe');

    expect($cctv->fresh()->failure_strikes)->toBe(2);

    $this->service->applySuccess($cctv->fresh(), 'probe');

    expect($cctv->fresh()->failure_strikes)->toBe(0);

    $this->service->applyFailure($cctv->fresh(), 'probe');
    $this->service->applyFailure($cctv->fresh(), 'probe');

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(2);

    Queue::assertNothingPushed();
});

test('sumber flapping beralternatif: nol transisi, nol alert; kematian nyata: satu transisi satu alert', function () {
    Queue::fake();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    // Flapping: gagal-sukses bergantian — strike tidak pernah berurutan 3.
    foreach (range(1, 6) as $i) {
        $i % 2 === 0
            ? $this->service->applySuccess($cctv->fresh(), 'webhook')
            : $this->service->applyFailure($cctv->fresh(), 'webhook');
    }

    expect($cctv->fresh()->status)->toBe('online');
    Queue::assertNothingPushed();

    // Kematian nyata: tiga kegagalan berurutan → satu transisi + satu alert agregat.
    $this->service->applyFailure($cctv->fresh(), 'probe');
    $this->service->applyFailure($cctv->fresh(), 'probe');
    $this->service->applyFailure($cctv->fresh(), 'probe');

    expect($cctv->fresh()->status)->toBe('offline');
    Queue::assertPushed(CctvDapurAlertJob::class, 1);
});

test('transisi offline membuat entri kerusakan; pemulihan men-selesaikan (checklist hardware)', function () {
    Queue::fake();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    $this->service->applyFailure($cctv, 'probe');
    $this->service->applyFailure($cctv->fresh(), 'probe');
    $this->service->applyFailure($cctv->fresh(), 'probe');

    $entry = CctvAnomalyReport::where('cctv_id', $cctv->id)->where('auto_detected', true)->first();
    expect($entry)->not->toBeNull()
        ->and($entry->admin_id)->toBeNull()
        ->and($entry->resolved_at)->toBeNull();

    // Kamera pulih → entri otomatis ditandai selesai.
    expect($this->service->applySuccess($cctv->fresh(), 'probe'))->toBe('online')
        ->and($entry->fresh()->resolved_at)->not->toBeNull();
});

test('kamera offline pulih ke online pada threshold pemulihan default (1)', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);

    expect($this->service->applySuccess($cctv, 'probe'))->toBe('online')
        ->and($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->status_changed_at)->not->toBeNull()
        ->and($cctv->fresh()->failure_strikes)->toBe(0);
});

test('threshold pemulihan bisa dinaikkan lewat config', function () {
    config(['cctv.flapping.recovery_threshold' => 2]);
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);

    expect($this->service->applySuccess($cctv, 'probe'))->toBeNull()
        ->and($cctv->fresh()->status)->toBe('offline')
        ->and($cctv->fresh()->recovery_strikes)->toBe(1);

    expect($this->service->applySuccess($cctv->fresh(), 'probe'))->toBe('online')
        ->and($cctv->fresh()->status)->toBe('online');
});

test('kamera maintenance tidak pernah disentuh state machine', function () {
    Queue::fake();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'maintenance']);

    for ($i = 0; $i < 5; $i++) {
        expect($this->service->applyFailure($cctv, 'probe'))->toBeNull();
    }

    expect($this->service->applySuccess($cctv, 'probe'))->toBeNull();

    expect($cctv->fresh()->status)->toBe('maintenance')
        ->and($cctv->fresh()->failure_strikes)->toBe(0);

    Queue::assertNothingPushed();
});

test('kamera unconfigured (default offline, tanpa riwayat transisi) tidak memicu entri kerusakan maupun alert', function () {
    Queue::fake();
    // Skenario lingkungan dev/placeholder: kamera berstatus default offline dan
    // targetnya belum pernah terverifikasi hidup (status_changed_at null).
    // Kegagalan probe berulang tidak boleh memicu transisi/entri/alert —
    // itu bukan kematian hardware, hanya belum terkonfigurasi.
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);

    expect($cctv->fresh()->status_changed_at)->toBeNull();

    for ($i = 0; $i < 5; $i++) {
        expect($this->service->applyFailure($cctv->fresh(), 'probe'))->toBeNull();
    }

    expect($cctv->fresh()->status)->toBe('offline')
        ->and(CctvAnomalyReport::where('cctv_id', $cctv->id)->where('auto_detected', true)->count())->toBe(0);

    Queue::assertNothingPushed();
});

test('transisi offline mencatat event log terstruktur', function () {
    Illuminate\Support\Facades\Log::spy();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    $this->service->applyFailure($cctv, 'webhook');
    $this->service->applyFailure($cctv->fresh(), 'webhook');
    $this->service->applyFailure($cctv->fresh(), 'webhook');

    // Guard ?? null: call info lain boleh tanpa key ini (akses langsung =
    // ErrorException di matcher Mockery). Cast (string): id model in-memory
    // adalah objek Ulid (Str::ulid), sedangkan log mencatat id dari model
    // fresh() = string — perbandingan === antar tipe selalu false.
    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message, array $context) => $message === 'Status CCTV bertransisi ke offline'
            && ($context['event'] ?? null) === 'cctv.status_changed'
            && (string) ($context['cctv_id'] ?? null) === (string) $cctv->id
            && ($context['to'] ?? null) === 'offline'
            && ($context['trigger'] ?? null) === 'webhook')
        ->once();
});
