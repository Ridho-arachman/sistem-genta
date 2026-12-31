<?php

use App\Models\Dapur;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('pengawas can auto check-in to an assigned dapur within radius', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create();
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => (float) $dapur->latitude,
            'lng' => (float) $dapur->longitude,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertOk()
        ->assertJson(['status' => 'checked_in', 'dapur_id' => $dapur->id]);
});

test('pengawas cannot auto check-in to a dapur they are not assigned to', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create(); // not attached

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => (float) $dapur->latitude,
            'lng' => (float) $dapur->longitude,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertForbidden();
});

test('repeated geofence entry returns checked_in each time', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create();
    $pengawas->dapurs()->attach($dapur->id);

    $payload = [
        'dapur_id' => $dapur->id,
        'lat' => (float) $dapur->latitude,
        'lng' => (float) $dapur->longitude,
        'trigger' => 'entry',
        'gps_accuracy' => 10,
        'gps_captured_at' => Carbon::now()->toISOString(),
        'is_mock_location' => false,
    ];

    $this->actingAs($pengawas, 'sanctum')->postJson('/api/mobile/absensi/auto-checkin', $payload)->assertOk();

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', $payload)
        ->assertOk()
        ->assertJson(['status' => 'checked_in', 'dapur_id' => $dapur->id]);
});

test('api mobile dibatasi tiga puluh permintaan per menit per user', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create();
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum');

    for ($i = 0; $i < 30; $i++) {
        $this->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => (float) $dapur->latitude,
            'lng' => (float) $dapur->longitude,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])->assertStatus(200);
    }

    $this->postJson('/api/mobile/absensi/auto-checkin', [
        'dapur_id' => $dapur->id,
        'lat' => (float) $dapur->latitude,
        'lng' => (float) $dapur->longitude,
        'trigger' => 'entry',
        'gps_accuracy' => 10,
        'gps_captured_at' => Carbon::now()->toISOString(),
        'is_mock_location' => false,
    ])->assertStatus(429);
});

test('admin can store an fcm token', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin, 'sanctum')
        ->postJson('/api/mobile/fcm-token', [
            'token' => 'token-abc',
            'platform' => 'android',
        ])
        ->assertOk()
        ->assertJson(['status' => 'ok']);

    $this->assertDatabaseHas('fcm_tokens', ['user_id' => $admin->id, 'token' => 'token-abc']);
});

test('auto check-in tolak titik di luar radius dapur', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $pengawas->dapurs()->attach($dapur->id);

    // ~20 km dari dapur, jelas di luar radius 150 m.
    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => -6.3352,
            'lng' => 106.3568,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertStatus(422);
});

test('auto check-in tolak mock location', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => (float) $dapur->latitude,
            'lng' => (float) $dapur->longitude,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => true,
        ])
        ->assertStatus(422);
});

test('auto check-in tolak timestamp basi (stale)', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => (float) $dapur->latitude,
            'lng' => (float) $dapur->longitude,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->subMinutes(5)->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertStatus(422);
});

test('auto check-in tolak akurasi GPS melebihi batas', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => (float) $dapur->latitude,
            'lng' => (float) $dapur->longitude,
            'trigger' => 'entry',
            'gps_accuracy' => 200,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertStatus(422);
});

test('auto check-in tolak dapur tanpa koordinat', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create([
        'latitude' => null,
        'longitude' => null,
    ]);
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => -6.1352,
            'lng' => 106.1568,
            'trigger' => 'entry',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertStatus(422);
});

test('auto check-in dwell tetap diabaikan (ignored)', function () {
    $pengawas = User::factory()->pengawas()->create();
    $dapur = Dapur::factory()->create();
    $pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($pengawas, 'sanctum')
        ->postJson('/api/mobile/absensi/auto-checkin', [
            'dapur_id' => $dapur->id,
            'lat' => -6.9999,
            'lng' => 106.9999,
            'trigger' => 'dwell',
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
        ])
        ->assertOk()
        ->assertJson(['status' => 'ignored']);
});
