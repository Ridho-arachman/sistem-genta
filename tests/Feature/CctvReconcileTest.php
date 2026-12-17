<?php

use App\Jobs\CctvProbeJob;
use App\Models\Cctv;
use App\Models\Dapur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->dapur = Dapur::factory()->create();

    config(['cctv.mediamtx.api' => 'http://mediamtx.test:9997']);
});

function reconcilePath(string $name, bool $available): array
{
    return ['name' => $name, 'available' => $available, 'ready' => $available, 'online' => true];
}

test('siklus penuh: available sukses, ambigu pull-mode di-probe, push-mode kena strike, path hilang di-register ulang', function () {
    Queue::fake();

    $a = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'offline']);
    $b = Cctv::factory()->create(['dapur_id' => $this->dapur->id]);
    $c = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'rtsp_url' => null]);
    $d = Cctv::factory()->create(['dapur_id' => $this->dapur->id]); // pull, path hilang
    $e = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'rtsp_url' => null]); // push, path hilang

    Http::fake([
        'mediamtx.test:9997/v3/paths/list*' => Http::response([
            'itemCount' => 3,
            'pageCount' => 1,
            'page' => 1,
            'items' => [
                reconcilePath((string) $a->stream_key, true),
                reconcilePath((string) $b->stream_key, false),
                reconcilePath((string) $c->stream_key, false),
            ],
        ], 200),
        'mediamtx.test:9997/v3/config/paths/replace/*' => Http::response(['status' => 'ok'], 200),
    ]);

    $this->artisan('cctv:reconcile')->assertOk();

    // A: available=true → sukses → pulih online.
    expect($a->fresh()->status)->toBe('online')
        ->and($a->fresh()->failure_strikes)->toBe(0);

    // B: pull-mode available=false → ambigu → masuk chunk probe, status belum diubah.
    expect($b->fresh()->status)->toBe('online')
        ->and($b->fresh()->failure_strikes)->toBe(0);

    // C: push-mode available=false → publisher putus = fakta → strike.
    expect($c->fresh()->status)->toBe('online')
        ->and($c->fresh()->failure_strikes)->toBe(1);

    // D+E: path hilang → re-register (addPath = replace).
    Http::assertSent(fn ($request) => $request->url() === 'http://mediamtx.test:9997/v3/config/paths/replace/'.$d->stream_key);
    Http::assertSent(fn ($request) => $request->url() === 'http://mediamtx.test:9997/v3/config/paths/replace/'.$e->stream_key);

    // Probe hanya untuk pull-mode ambigu + pull-mode baru terdaftar (B, D) —
    // push-mode baru terdaftar (E) tidak diprobe (menunggu publisher).
    Queue::assertPushed(CctvProbeJob::class, function ($job) use ($b, $d) {
        return $job->cctvIds === [(string) $b->id, (string) $d->id] && $job->warm === false;
    });
});

test('MediaMTX tidak bisa dihubungi: siklus dilewati tanpa mengubah status', function () {
    Queue::fake();
    Http::fake(['mediamtx.test:9997/*' => Http::response(['status' => 'error'], 500)]);

    $cctv = Cctv::factory()->create(['dapur_id' => $this->dapur->id, 'status' => 'online']);

    $this->artisan('cctv:reconcile')
        ->expectsOutput('MediaMTX tidak bisa dihubungi — siklus dilewati.')
        ->assertOk();

    expect($cctv->fresh()->status)->toBe('online')
        ->and($cctv->fresh()->failure_strikes)->toBe(0);

    Queue::assertNothingPushed();
});

test('Control API belum dikonfigurasi: siklus dilewati', function () {
    config(['cctv.mediamtx.api' => null]);
    Http::fake();

    $this->artisan('cctv:reconcile')
        ->expectsOutput('Control API MediaMTX belum dikonfigurasi — rekonsiliasi dilewati.')
        ->assertOk();

    Http::assertNothingSent();
});

test('budget re-register per siklus dihormati', function () {
    config(['cctv.reconcile.reregister_chunk' => 1]);
    Queue::fake();
    Http::fake([
        'mediamtx.test:9997/v3/paths/list*' => Http::response(['itemCount' => 0, 'pageCount' => 1, 'page' => 1, 'items' => []], 200),
        'mediamtx.test:9997/v3/config/paths/replace/*' => Http::response(['status' => 'ok'], 200),
    ]);

    $pertama = Cctv::factory()->create(['dapur_id' => $this->dapur->id]);
    $kedua = Cctv::factory()->create(['dapur_id' => $this->dapur->id]);

    $this->artisan('cctv:reconcile')->assertOk();

    Http::assertSent(fn ($request) => str_contains($request->url(), '/v3/config/paths/replace/'), 1);

    // Hanya yang ter-register yang masuk probe; yang kehabisan budget tidak.
    Queue::assertPushed(CctvProbeJob::class, function ($job) use ($pertama, $kedua) {
        return in_array((string) $pertama->id, $job->cctvIds)
            && ! in_array((string) $kedua->id, $job->cctvIds);
    });
});

test('siklus mencatat log dengan durasi untuk bukti waktu', function () {
    Log::spy();
    Queue::fake();
    Http::fake([
        'mediamtx.test:9997/v3/paths/list*' => Http::response(['itemCount' => 0, 'pageCount' => 1, 'page' => 1, 'items' => []], 200),
        'mediamtx.test:9997/v3/config/paths/replace/*' => Http::response(['status' => 'ok'], 200),
    ]);

    Cctv::factory()->create(['dapur_id' => $this->dapur->id]);

    $this->artisan('cctv:reconcile')->assertOk();

    Log::shouldHaveReceived('info')
        ->withArgs(fn (string $message, array $context) => $message === 'cctv:reconcile cycle'
            && isset($context['seconds']) && is_float($context['seconds'])
            && $context['re_registered'] === 1)
        ->once();
});
