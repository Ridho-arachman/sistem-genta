<?php

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->user = User::factory()->create(['role' => 'humas']);

    foreach ([$this->roomA, $this->roomB] as $room) {
        UserRoomRole::query()->create([
            'user_id' => $this->user->id,
            'room_id' => $room->id,
            'module_id' => 'humas',
            'role' => 'admin_unit',
            'is_active' => true,
        ]);
    }

    $this->user->setActiveRoom($this->roomA->id);

    // Data di tiap room untuk menguji RoomScope setelah switch.
    $this->beritaA = Berita::factory()->draft()->create(['room_id' => $this->roomA->id, 'author_id' => $this->user->id]);
    $this->beritaB = Berita::factory()->draft()->create(['room_id' => $this->roomB->id, 'author_id' => $this->user->id]);
});

test('user dengan 2 room bisa switch tanpa login ulang', function () {
    $this->actingAs($this->user)
        ->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect('/portal')
        ->assertSessionHas('status', 'Ruangan aktif berhasil diubah.');

    expect((string) $this->user->fresh()->active_room_id)->toBe((string) $this->roomB->id);
});

test('switch ke room yang tidak dimiliki -> 403', function () {
    $otherRoom = Room::factory()->create(['kode' => 'room-other', 'is_active' => true]);

    $this->actingAs($this->user)
        ->post(route('room.switch'), ['room_id' => (string) $otherRoom->id])
        ->assertForbidden();

    // Room aktif tidak berubah.
    expect((string) $this->user->fresh()->active_room_id)->toBe((string) $this->roomA->id);
});

test('setelah switch, query data mengikuti room baru (RoomScope)', function () {
    // Sebelum switch: hanya berita room A yang terlihat.
    $this->actingAs($this->user);
    expect(Berita::count())->toBe(1);

    $this->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect('/portal');

    // Auth instance perlu di-refresh supaya scope memakai active_room_id baru.
    $this->actingAs($this->user->fresh());
    $beritas = Berita::all();

    expect($beritas)->toHaveCount(1)
        ->and((string) $beritas->first()->id)->toBe((string) $this->beritaB->id);
});

test('redirect kembali ke halaman sebelumnya (session intended) setelah switch', function () {
    $this->actingAs($this->user)
        ->withSession(['url.intended' => route('portal')])
        ->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect(route('portal'));
});

test('session active_room_id ter-update setelah switch', function () {
    $this->actingAs($this->user)
        ->post(route('room.switch'), ['room_id' => (string) $this->roomB->id]);

    expect(session('active_room_id'))->toBe((string) $this->roomB->id);
});

test('switch tanpa room_id -> gagal validasi', function () {
    $this->actingAs($this->user)
        ->post(route('room.switch'), [])
        ->assertSessionHasErrors('room_id');
});
