<?php

use App\Models\Cctv;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin dashboard shows real dapur camera progress and status', function () {
    $admin = User::factory()->admin()->create();

    $dapur = Dapur::factory()->create(['nama' => 'Dapur Uji']);
    Cctv::factory()->create(['dapur_id' => $dapur->id, 'status' => 'online']);
    Cctv::factory()->create(['dapur_id' => $dapur->id, 'status' => 'offline']);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('50%')
        ->assertSee('Perlu perhatian');
});

test('dapur with every camera online shows full progress', function () {
    $admin = User::factory()->admin()->create();

    $dapur = Dapur::factory()->create();
    Cctv::factory()->count(2)->create(['dapur_id' => $dapur->id, 'status' => 'online']);

    expect($dapur->fresh()->progress)->toBe(100)
        ->and($dapur->fresh()->status)->toBe('operasional');
});

test('admin dashboard shows chart data for laporan and cctv', function () {
    $admin = User::factory()->admin()->create();

    Laporan::factory()->create(['created_at' => now()->subDays(2)]);
    Laporan::factory()->create(['created_at' => now()->subDays(2)]);
    Laporan::factory()->create(['created_at' => now()->subDays(5)]);

    Cctv::factory()->count(3)->create(['status' => 'online']);
    Cctv::factory()->count(2)->create(['status' => 'offline']);
    Cctv::factory()->create(['status' => 'maintenance']);

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();

    $response->assertSee('3');
    $response->assertSee('2');
    $response->assertSee('1');
    $response->assertSee('Online');
    $response->assertSee('Offline');
    $response->assertSee('Maintenance');
});

test('admin dashboard counts inspected laporan as selesai', function () {
    $admin = User::factory()->admin()->create();

    Laporan::factory()->create(['status' => 'diperiksa', 'created_at' => today()]);
    Laporan::factory()->create(['status' => 'temuan', 'created_at' => today()]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('1 selesai · 1 perlu tindak lanjut');
});
