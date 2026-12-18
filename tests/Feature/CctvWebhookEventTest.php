<?php

use App\Jobs\CctvDapurAlertJob;
use App\Jobs\CctvWebhookEventJob;
use App\Models\Cctv;
use App\Models\Dapur;
use App\Services\CctvStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->dapur = Dapur::factory()->create();
});

test('event available memulihkan kamera offline', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);

    (new CctvWebhookEventJob((string) $cctv->stream_key, 'available'))
        ->handle(app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(0);
});

test('event unavailable menimbun strike dan mentransisikan ke offline pada ambang', function () {
    Queue::fake();
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    (new CctvWebhookEventJob((string) $cctv->stream_key, 'unavailable'))->handle(app(CctvStatusService::class));
    (new CctvWebhookEventJob((string) $cctv->stream_key, 'unavailable'))->handle(app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(2);

    Queue::assertNothingPushed();

    (new CctvWebhookEventJob((string) $cctv->stream_key, 'unavailable'))->handle(app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('offline');

    Queue::assertPushed(CctvDapurAlertJob::class, 1);
});

test('event available mereset strike kegagalan', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    (new CctvWebhookEventJob((string) $cctv->stream_key, 'unavailable'))->handle(app(CctvStatusService::class));
    (new CctvWebhookEventJob((string) $cctv->stream_key, 'available'))->handle(app(CctvStatusService::class));
    (new CctvWebhookEventJob((string) $cctv->stream_key, 'unavailable'))->handle(app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(1);
});

test('path tak dikenal diabaikan tanpa error', function () {
    (new CctvWebhookEventJob('path-tak-dikenal', 'unavailable'))
        ->handle(app(CctvStatusService::class));

    expect(Cctv::count())->toBe(0);
});

test('kamera maintenance mengabaikan event webhook', function () {
    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'maintenance']);

    (new CctvWebhookEventJob((string) $cctv->stream_key, 'unavailable'))
        ->handle(app(CctvStatusService::class));

    expect($cctv->fresh()->status)->toBe('maintenance')
        ->and($cctv->fresh()->failure_strikes)->toBe(0);
});
