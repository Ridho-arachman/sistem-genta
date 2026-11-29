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
        ->assertSee(route('admin.settings.profile.update'));
});

test('manajerial dashboard tetap pakai tautan profil, bukan modal', function () {
    $manajerial = User::factory()->manajerial()->create();

    $response = $this->actingAs($manajerial)
        ->get(route('manajerial.dashboard'))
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
