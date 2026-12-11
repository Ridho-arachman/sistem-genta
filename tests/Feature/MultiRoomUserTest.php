<?php

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Gap issue #89: satu user dengan peran berbeda di dua room. Kapabilitas
 * Gate-level sudah diuji RoomPolicyTest (viewer room A vs editor room B);
 * file ini menguji pintu rute HTTP: kapabilitas mengikuti room aktif dan
 * berganti saat user switch room.
 */
beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->user = User::factory()->create(['role' => 'humas']);

    // viewer di room A, editor di room B: peran berbeda per room.
    UserRoomRole::query()->create([
        'user_id' => $this->user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    UserRoomRole::query()->create([
        'user_id' => $this->user->id,
        'room_id' => $this->roomB->id,
        'module_id' => 'humas',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $this->user->setActiveRoom($this->roomA->id);

    $this->beritaA = Berita::factory()->draft()->create(['room_id' => $this->roomA->id]);
    $this->beritaB = Berita::factory()->draft()->create(['room_id' => $this->roomB->id]);
});

test('viewer di room A: index lolos, edit berita room A ditolak 403', function () {
    $this->actingAs($this->user)
        ->get(route('humas.berita.index'))
        ->assertOk();

    $this->actingAs($this->user)
        ->get(route('humas.berita.edit', $this->beritaA))
        ->assertForbidden();
});

test('setelah switch ke room B kapabilitas naik jadi editor: edit berita B diizinkan, hapus tetap ditolak', function () {
    $this->actingAs($this->user)
        ->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect('/portal');

    // Auth instance di-refresh supaya policy memakai active room baru.
    $this->actingAs($this->user->fresh());

    $this->get(route('humas.berita.edit', $this->beritaB))->assertOk();

    // editor < admin_unit: hapus tetap 403.
    $this->delete(route('humas.berita.destroy', $this->beritaB))->assertForbidden();
});

test('switch kembali ke room A mengembalikan kapabilitas viewer (edit ditolak lagi)', function () {
    $this->actingAs($this->user);
    $this->post(route('room.switch'), ['room_id' => (string) $this->roomB->id]);
    $this->post(route('room.switch'), ['room_id' => (string) $this->roomA->id]);

    $this->actingAs($this->user->fresh());

    $this->get(route('humas.berita.edit', $this->beritaA))->assertForbidden();
});
