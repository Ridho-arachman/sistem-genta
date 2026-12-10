<?php

use App\Models\Dapur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
});

// ==================== UNDANGAN AKUN ====================

test('admin dapat mengundang user tanpa password (link reset dikirim via email)', function () {
    $dapur = Dapur::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Pengawas Baru',
            'email' => 'pengawas.baru@example.com',
            'role' => 'pengawas',
            'kabupaten_kota' => $dapur->kabupaten_kota,
            'dapur_ids' => [$dapur->id],
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users'))
        ->assertSessionHas('status', 'User berhasil diundang. Link reset password telah dikirim ke email.');

    $user = User::where('email', 'pengawas.baru@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->must_change_password)->toBeTrue();
    expect($user->is_active)->toBeTrue();

    // Verifikasi token reset password dibuat
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeTrue();
});

test('admin dapat mengundang user divisi humas tanpa password', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Staff Humas',
            'email' => 'humas@example.com',
            'role' => 'humas',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.users'))
        ->assertSessionHas('status');

    $user = User::where('email', 'humas@example.com')->first();
    expect($user->role)->toBe('humas');
    expect($user->must_change_password)->toBeTrue();

    // Verifikasi token reset password dibuat
    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeTrue();
});

test('admin tidak bisa mengundang user dengan email yang sudah terdaftar', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Duplikat',
            'email' => 'existing@example.com',
            'role' => 'humas',
        ])
        ->assertSessionHasErrors('email');
});

// ==================== LOGIN DENGAN AKUN NONAKTIF ====================

test('akun nonaktif tidak bisa login', function () {
    $user = User::factory()->create([
        'email' => 'inactive@example.com',
        'password' => bcrypt('password123'),
        'role' => 'pengawas',
        'is_active' => false,
    ]);

    $this->post(route('login'), [
        'email' => 'inactive@example.com',
        'password' => 'password123',
    ])->assertSessionHasErrors('email');

    expect(auth()->check())->toBeFalse();
});

test('sesi lama dicabut saat akun dinonaktifkan', function () {
    $user = User::factory()->create([
        'email' => 'tobedeactivated@example.com',
        'password' => bcrypt('password123'),
        'role' => 'pengawas',
        'is_active' => true,
    ]);

    $this->actingAs($user);
    expect(auth()->check())->toBeTrue();

    // Admin menonaktifkan akun
    $this->actingAs($this->admin)
        ->post(route('admin.users.deactivate', $user))
        ->assertRedirect(route('admin.users'));

    expect($user->fresh()->is_active)->toBeFalse();

    // Request berikutnya dengan sesi lama harus gagal (login ditolak)
    $response = $this->post(route('login'), [
        'email' => 'tobedeactivated@example.com',
        'password' => 'password123',
    ]);
    $response->assertSessionHasErrors('email');
    expect(auth()->check())->toBeFalse();
});

// ==================== LOGIN DENGAN MUST_CHANGE_PASSWORD ====================

test('login dengan must_change_password diarahkan ke form ganti password', function () {
    $user = User::factory()->create([
        'email' => 'changepw@example.com',
        'password' => bcrypt('password123'),
        'role' => 'humas',
        'must_change_password' => true,
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('password.change'));
});

test('user dengan must_change_password bisa akses form ganti password', function () {
    $user = User::factory()->create([
        'email' => 'changepw2@example.com',
        'password' => bcrypt('password123'),
        'role' => 'humas',
        'must_change_password' => true,
    ]);

    $this->actingAs($user)
        ->get(route('password.change'))
        ->assertOk();
});

test('mengubah password menghapus flag must_change_password', function () {
    $user = User::factory()->create([
        'email' => 'changepw3@example.com',
        'password' => bcrypt('oldpassword'),
        'role' => 'humas',
        'must_change_password' => true,
    ]);

    $this->actingAs($user)
        ->put(route('password.change.update'), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertRedirect(route('dashboard'));

    expect($user->fresh()->must_change_password)->toBeFalse();
    expect(auth()->user()->fresh()->must_change_password)->toBeFalse();
});
