<?php

use App\Jobs\CctvDapurAlertJob;
use App\Models\Cctv;
use App\Models\Dapur;
use App\Services\FcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('agregat: 8 kamera offline satu dapur menghasilkan SATU notifikasi ringkas berisi jumlah', function () {
    $dapur = Dapur::factory()->create(['nama' => 'Dapur Uji Agregat']);
    // Kematian terverifikasi: status_changed_at terisi (pernah bertransisi).
    Cctv::factory()->count(8)->create([
        'dapur_id' => $dapur->id,
        'status' => 'offline',
        'status_changed_at' => now(),
    ]);

    $fcm = $this->mock(FcmService::class);
    $fcm->shouldReceive('sendToAdmins')
        ->once()
        ->withArgs(function (array $notification, array $data) {
            return str_contains($notification['body'], 'Dapur Uji Agregat: 8 kamera offline')
                && $data['type'] === 'cctv_dapur_alert'
                && $data['offline_count'] === 8;
        });

    (new CctvDapurAlertJob((string) $dapur->id))->handle($fcm);
});

test('tidak ada notifikasi bila tidak ada kamera offline (semua pulih sebelum job jalan)', function () {
    $dapur = Dapur::factory()->create();
    Cctv::factory()->count(3)->create(['dapur_id' => $dapur->id, 'status' => 'online']);

    $fcm = $this->mock(FcmService::class);
    $fcm->shouldReceive('sendToAdmins')->never();

    (new CctvDapurAlertJob((string) $dapur->id))->handle($fcm);
});

test('kamera maintenance tidak dihitung sebagai offline', function () {
    $dapur = Dapur::factory()->create();
    Cctv::factory()->create(['dapur_id' => $dapur->id, 'status' => 'maintenance']);

    $fcm = $this->mock(FcmService::class);
    $fcm->shouldReceive('sendToAdmins')->never();

    (new CctvDapurAlertJob((string) $dapur->id))->handle($fcm);
});

test('kamera unconfigured (offline tanpa riwayat transisi) tidak dihitung — hanya kematian terverifikasi', function () {
    $dapur = Dapur::factory()->create(['nama' => 'Dapur Campur']);
    // 3 "hantu": default offline, belum pernah terverifikasi hidup di lingkungan
    // ini (target belum terkonfigurasi / data lama) — bukan kerusakan hardware.
    Cctv::factory()->count(3)->create(['dapur_id' => $dapur->id, 'status' => 'offline']);
    // 1 kematian terverifikasi (bertransisi state machine).
    Cctv::factory()->create([
        'dapur_id' => $dapur->id,
        'status' => 'offline',
        'status_changed_at' => now(),
    ]);

    $fcm = $this->mock(FcmService::class);
    $fcm->shouldReceive('sendToAdmins')
        ->once()
        ->withArgs(function (array $notification, array $data) {
            return str_contains($notification['body'], 'Dapur Campur: 1 kamera offline')
                && $data['offline_count'] === 1;
        });

    (new CctvDapurAlertJob((string) $dapur->id))->handle($fcm);
});

test('dapur yang seluruh kameranya unconfigured tidak memicu notifikasi', function () {
    $dapur = Dapur::factory()->create();
    Cctv::factory()->count(4)->create(['dapur_id' => $dapur->id, 'status' => 'offline']);

    $fcm = $this->mock(FcmService::class);
    $fcm->shouldReceive('sendToAdmins')->never();

    (new CctvDapurAlertJob((string) $dapur->id))->handle($fcm);
});

test('dispatch berulang untuk dapur sama dedupe menjadi satu notifikasi (cooldown per dapur)', function () {
    $dapur = Dapur::factory()->create();
    Cctv::factory()->count(5)->create([
        'dapur_id' => $dapur->id,
        'status' => 'offline',
        'status_changed_at' => now(),
    ]);

    $fcm = $this->mock(FcmService::class);
    $fcm->shouldReceive('sendToAdmins')->once();

    // Delapan transisi offline (dapur sama) men-dispatch job delapan kali;
    // cooldown Cache per dapur (melengkapi jendela unique) menyisakannya
    // menjadi satu notifikasi — berlaku lintas driver queue, bukan hanya async.
    for ($i = 0; $i < 8; $i++) {
        CctvDapurAlertJob::dispatch((string) $dapur->id);
    }
});

test('jendela unique = agregasi + cooldown per dapur', function () {
    config([
        'cctv.alerts.aggregate_seconds' => 60,
        'cctv.flapping.alert_cooldown_minutes' => 5,
    ]);

    $job = new CctvDapurAlertJob('dapur-x');

    expect($job->uniqueId())->toBe('cctv-dapur-alert:dapur-x');

    $until = $job->uniqueUntil();
    $expectedSeconds = 60 + 5 * 60; // agregasi + cooldown
    $delta = now()->diffInSeconds($until, true);

    expect($delta)->toBeGreaterThan($expectedSeconds - 5)
        ->and($delta)->toBeLessThanOrEqual($expectedSeconds + 5);
});
