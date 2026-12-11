<?php

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Gap issue #89: user tanpa akses ke room harus ditolak 403 eksplisit di pintu
 * rute/policy (HTTP), bukan hanya cek Gate level. Skenario Gate-levelnya sudah
 * dikunci RoomPolicyTest; file ini mengunci pintu HTTP-nya.
 */
beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->beritaA = Berita::factory()->draft()->create(['room_id' => $this->roomA->id]);
    $this->beritaB = Berita::factory()->draft()->create(['room_id' => $this->roomB->id]);
});

test('user tanpa baris user_room_roles ditolak 403 di pintu rute index', function () {
    $user = User::factory()->create(['role' => 'humas']);
    // Punya active room (middleware room.context lolos) tapi nol grant.
    $user->forceFill(['active_room_id' => $this->roomA->id])->saveQuietly();

    $this->actingAs($user)
        ->get(route('humas.berita.index'))
        ->assertForbidden();
});

test('user tanpa grant untuk room target ditolak 403 walau active room menunjuk room itu', function () {
    $user = User::factory()->create(['role' => 'humas']);
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    // Active room dipindah ke room tanpa grant (grant dicabut / session basi).
    $user->forceFill(['active_room_id' => $this->roomB->id])->saveQuietly();

    $this->actingAs($user)
        ->get(route('humas.berita.index'))
        ->assertForbidden();

    // Data room B terlihat oleh scope room aktif, tapi tanpa grant tetap 403.
    $this->actingAs($user)
        ->get(route('humas.berita.edit', $this->beritaB))
        ->assertForbidden();
});

test('baris user_room_roles non-aktif ditolak 403 di pintu rute (fail-closed)', function () {
    $user = User::factory()->create(['role' => 'humas']);
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => false,
    ]);
    $user->forceFill(['active_room_id' => $this->roomA->id])->saveQuietly();

    $this->actingAs($user)
        ->get(route('humas.berita.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('humas.berita.show', $this->beritaA))
        ->assertForbidden();
});
