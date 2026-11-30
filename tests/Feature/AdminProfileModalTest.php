<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin dashboard membuka profil lewat modal', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();

    $response->assertSee('open-profile-modal')
        ->assertSee('close-profile-modal')
        ->assertSee(route('admin.settings.profile.update'));
});

test('halaman profil standalone tetap tampil batal ke dashboard', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->get(route('admin.settings.profile'))
        ->assertOk();

    $response->assertSee(route('admin.dashboard'))
        ->assertDontSee('close-profile-modal');
});

test('pimpinan dashboard tetap pakai tautan profil, bukan modal', function () {
    $pimpinan = User::factory()->pimpinan()->create();

    $response = $this->actingAs($pimpinan)
        ->get(route('pimpinan.dashboard'))
        ->assertOk();

    $response->assertDontSee('open-profile-modal');
});

test('halaman profil admin tetap dapat diakses langsung', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.settings.profile'))
        ->assertOk()
        ->assertSee('Pengaturan Profil');
});
