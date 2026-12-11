<?php

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'nama' => 'Room Alpha', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'nama' => 'Room Bravo', 'is_active' => true]);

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
});

test('route existing humas.berita.index hanya menampilkan data room aktif dari session', function () {
    Berita::factory()->draft()->create([
        'judul' => 'Berita Ruang Alpha',
        'room_id' => $this->roomA->id,
        'author_id' => $this->user->id,
    ]);
    Berita::factory()->draft()->create([
        'judul' => 'Berita Ruang Bravo',
        'room_id' => $this->roomB->id,
        'author_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('humas.berita.index'))
        ->assertOk()
        ->assertSee('Berita Ruang Alpha')
        ->assertDontSee('Berita Ruang Bravo');
});

test('setelah room.switch, route existing humas.berita.index menampilkan data room baru', function () {
    Berita::factory()->draft()->create([
        'judul' => 'Berita Ruang Alpha',
        'room_id' => $this->roomA->id,
        'author_id' => $this->user->id,
    ]);
    Berita::factory()->draft()->create([
        'judul' => 'Berita Ruang Bravo',
        'room_id' => $this->roomB->id,
        'author_id' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    // Ganti room aktif lewat route existing room.switch (bukan route baru).
    $this->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect('/portal');

    // Auth instance di-refresh supaya RoomScope memakai active_room_id baru.
    $this->actingAs($this->user->fresh());

    $this->get(route('humas.berita.index'))
        ->assertOk()
        ->assertSee('Berita Ruang Bravo')
        ->assertDontSee('Berita Ruang Alpha');
});
