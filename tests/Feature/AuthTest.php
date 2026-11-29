<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can login', function () {
    $user = User::factory()->admin()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->post(route('login'), [
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertSame((string) $user->getKey(), (string) $this->app->make('auth')->guard()->user()->getKey());
});

test('login fails with wrong password', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->post(route('login'), [
        'email' => 'test@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('user can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

test('guest cannot access dashboard', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('admin can access admin dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password123')]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

test('pengawas cannot access pengawas dashboard via web', function () {
    $pengawas = User::factory()->create(['role' => 'pengawas', 'password' => bcrypt('password123')]);

    $this->actingAs($pengawas)
        ->get(route('pengawas.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

test('manajerial can access manajerial dashboard', function () {
    $manajerial = User::factory()->create(['role' => 'manajerial', 'password' => bcrypt('password123')]);

    $this->actingAs($manajerial)
        ->get(route('manajerial.dashboard'))
        ->assertOk();
});

test('kepala_dapur can access kepala-dapur dashboard', function () {
    $kepalaDapur = User::factory()->create(['role' => 'kepala_dapur', 'password' => bcrypt('password123')]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($kepalaDapur)
        ->get(route('kepala-dapur.dashboard'))
        ->assertOk();
});

test('pengawas cannot access admin dashboard via web', function () {
    $pengawas = User::factory()->create(['role' => 'pengawas', 'password' => bcrypt('password123')]);

    $this->actingAs($pengawas)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

test('pengawas can access pengawas dashboard via app', function () {
    $pengawas = User::factory()->create(['role' => 'pengawas', 'password' => bcrypt('password123')]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($pengawas)
        ->get(route('pengawas.dashboard'))
        ->assertOk();
});

test('kepala dapur can access dashboard via app', function () {
    $kepala = User::factory()->create(['role' => 'kepala_dapur', 'password' => bcrypt('password123')]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($kepala)
        ->get(route('kepala-dapur.dashboard'))
        ->assertOk();
});

test('kepala dapur cannot access dashboard via web', function () {
    $kepala = User::factory()->create(['role' => 'kepala_dapur', 'password' => bcrypt('password123')]);

    $this->actingAs($kepala)
        ->get(route('kepala-dapur.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

test('admin cannot access admin dashboard via app', function () {
    $admin = User::factory()->create(['role' => 'admin', 'password' => bcrypt('password123')]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});

test('manajerial cannot access manajerial dashboard via app', function () {
    $manajerial = User::factory()->create(['role' => 'manajerial', 'password' => bcrypt('password123')]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($manajerial)
        ->get(route('manajerial.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
});
