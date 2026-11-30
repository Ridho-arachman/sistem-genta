<?php

use App\Models\Dapur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('tidak bisa membuat kepala dapur baru untuk dapur yang sudah memiliki kepala', function () {
    $admin = User::factory()->admin()->create();
    $dapur = Dapur::factory()->create();
    $lama = User::factory()->kepalaDapur()->create(['dapur_id' => $dapur->id]);

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Kepala Baru',
        'email' => 'kepalabaru@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'kepala_dapur',
        'dapur_id' => $dapur->id,
    ]);

    $response->assertSessionHasErrors('dapur_id');
    $response->assertSessionHasErrors('dapur_id', 'Dapur ini sudah memiliki Kepala Dapur:'.$lama->name.' Ubah atau hapus Kepala Dapur lama terlebih dahulu sebelum menetapkan Kepala Dapur baru.');
    expect(User::where('dapur_id', $dapur->id)->where('role', 'kepala_dapur')->count())->toBe(1);
});

test('tidak bisa mengubah user menjadi kepala dapur dapur yang sudah punya kepala lain', function () {
    $admin = User::factory()->admin()->create();
    $dapur = Dapur::factory()->create();
    $lama = User::factory()->kepalaDapur()->create(['dapur_id' => $dapur->id]);
    $baru = User::factory()->pengawas()->create();

    $response = $this->actingAs($admin)->put(route('admin.users.update', $baru), [
        'name' => $baru->name,
        'email' => $baru->email,
        'role' => 'kepala_dapur',
        'dapur_id' => $dapur->id,
    ]);

    $response->assertSessionHasErrors('dapur_id');
    expect(User::where('dapur_id', $dapur->id)->where('role', 'kepala_dapur')->count())->toBe(1);
    expect($baru->fresh()->role)->toBe('pengawas');
});

test('bisa mengedit kepala dapur untuk tetap di dapur miliknya sendiri', function () {
    $admin = User::factory()->admin()->create();
    $dapur = Dapur::factory()->create();
    $kepala = User::factory()->kepalaDapur()->create(['dapur_id' => $dapur->id]);

    $response = $this->actingAs($admin)->put(route('admin.users.update', $kepala), [
        'name' => 'Kepala Diupdate',
        'email' => $kepala->email,
        'role' => 'kepala_dapur',
        'dapur_id' => $dapur->id,
    ]);

    $response->assertSessionHasNoErrors('dapur_id');
    $response->assertRedirect(route('admin.users'));
    expect($kepala->fresh()->name)->toBe('Kepala Diupdate');
    expect((string) $kepala->fresh()->dapur_id)->toBe((string) $dapur->id);
});

test('bisa membuat kepala dapur baru untuk dapur yang belum punya kepala', function () {
    $admin = User::factory()->admin()->create();
    $dapur = Dapur::factory()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Kepala Baru',
        'email' => 'kepalabaru@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'kepala_dapur',
        'dapur_id' => $dapur->id,
    ]);

    $response->assertSessionHasNoErrors('dapur_id');
    $response->assertRedirect(route('admin.users'));
    expect(User::where('dapur_id', $dapur->id)->where('role', 'kepala_dapur')->count())->toBe(1);
});
