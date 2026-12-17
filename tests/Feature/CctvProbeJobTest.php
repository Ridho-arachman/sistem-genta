<?php

use App\Jobs\CctvProbeJob;
use App\Models\Cctv;
use App\Models\Dapur;
use App\Services\CctvStatusService;
use App\Services\MediaMtxClient;
use App\Services\RtspProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->dapur = Dapur::factory()->create();

    config(['cctv.hls_base' => 'http://mediamtx.test:8888']);
});

test('hasil probe dipetakan ke state machine: hidup sukses, mati strike', function () {
    $hidup = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);
    $mati = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    $client = $this->mock(MediaMtxClient::class);
    $client->shouldReceive('probeServingBulk')
        ->once()
        ->andReturn([
            (string) $hidup->stream_key => true,
            (string) $mati->stream_key => false,
        ]);

    (new CctvProbeJob([(string) $hidup->id, (string) $mati->id]))
        ->handle(app(MediaMtxClient::class), app(RtspProbe::class), app(CctvStatusService::class));

    expect($hidup->fresh()->status)->toBe('online')
        ->and($mati->fresh()->status)->toBe('online') // strike 1 dari 3 — belum transisi
        ->and($mati->fresh()->failure_strikes)->toBe(1);
});

test('probe tak terjangkau jatuh ke ffprobe sebagai last-resort', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);

    $client = $this->mock(MediaMtxClient::class);
    $client->shouldReceive('probeServingBulk')
        ->once()
        ->andReturn([(string) $cctv->stream_key => null]);

    $probe = $this->mock(RtspProbe::class);
    $probe->shouldReceive('isReachable')
        ->once()
        ->with($cctv->rtsp_url)
        ->andReturn(true);

    (new CctvProbeJob([(string) $cctv->id]))
        ->handle(app(MediaMtxClient::class), app(RtspProbe::class), app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('online');
});

test('tidak bisa diverifikasi sama sekali: status lama dipertahankan', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    $client = $this->mock(MediaMtxClient::class);
    $client->shouldReceive('probeServingBulk')
        ->once()
        ->andReturn([(string) $cctv->stream_key => null]);

    $probe = $this->mock(RtspProbe::class);
    $probe->shouldReceive('isReachable')->once()->andReturnNull();

    (new CctvProbeJob([(string) $cctv->id]))
        ->handle(app(MediaMtxClient::class), app(RtspProbe::class), app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(0)
        ->and($cctv->fresh()->last_checked_at)->not->toBeNull();
});

test('warm untuk cek tunggal setelah admin menyimpan', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);

    $client = $this->mock(MediaMtxClient::class);
    $client->shouldReceive('warmPath')
        ->once()
        ->with((string) $cctv->stream_key)
        ->andReturn(true);
    $client->shouldReceive('probeServingBulk')
        ->once()
        ->andReturn([(string) $cctv->stream_key => true]);

    (new CctvProbeJob([(string) $cctv->id], true))
        ->handle(app(MediaMtxClient::class), app(RtspProbe::class), app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('online');
});

test('kamera maintenance dan soft-delete tidak diprobe', function () {
    $maintenance = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'maintenance']);
    $deleted = Cctv::factory()->create(['dapur_id' => $this->dapur->id]);
    $deleted->delete();

    $client = $this->mock(MediaMtxClient::class);
    // Semua kamera tersaring di query job (maintenance + soft-delete) → probe tidak dipanggil.
    $client->shouldReceive('probeServingBulk')->never();

    (new CctvProbeJob([(string) $maintenance->id, (string) $deleted->id]))
        ->handle(app(MediaMtxClient::class), app(RtspProbe::class), app(CctvStatusService::class));

    expect($maintenance->fresh()->status)->toBe('maintenance');
});
