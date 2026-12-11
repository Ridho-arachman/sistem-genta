<?php

use App\Http\Controllers\PortalController;
use App\Models\Berita;
use App\Models\Dapur;
use App\Models\Pegawai;
use App\Models\Room;
use App\Models\UnitOrganisasi;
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

test('allRooms mengembalikan room milik user beserta modul dan stats', function () {
    $rooms = PortalController::allRooms($this->user);

    expect($rooms)->toHaveCount(2);

    $roomA = collect($rooms)->firstWhere(fn ($r) => (string) $r['room']->id === (string) $this->roomA->id);
    expect($roomA['modules'])->toContain('humas')
        ->and($roomA['roles'])->toContain('admin_unit')
        ->and($roomA['stats'])->toMatchArray([
            'berita' => 0,
            'pegawai' => 0,
            'dapur' => 0,
            'unit_organisasi' => 0,
        ]);
});

test('stats berisi jumlah data per room (agregat, bukan N+1)', function () {
    Berita::factory()->count(2)->create(['room_id' => $this->roomA->id, 'author_id' => $this->user->id]);
    Berita::factory()->count(1)->create(['room_id' => $this->roomB->id, 'author_id' => $this->user->id]);
    Pegawai::factory()->count(3)->create(['room_id' => $this->roomA->id]);
    UnitOrganisasi::factory()->count(2)->create(['room_id' => $this->roomB->id]);
    Dapur::factory()->count(1)->create(['room_id' => $this->roomB->id]);

    $rooms = collect(PortalController::allRooms($this->user));

    $roomA = $rooms->firstWhere(fn ($r) => (string) $r['room']->id === (string) $this->roomA->id);
    $roomB = $rooms->firstWhere(fn ($r) => (string) $r['room']->id === (string) $this->roomB->id);

    expect($roomA['stats']['berita'])->toBe(2)
        ->and($roomA['stats']['pegawai'])->toBe(3)
        ->and($roomA['stats']['unit_organisasi'])->toBe(0)
        ->and($roomB['stats']['berita'])->toBe(1)
        ->and($roomB['stats']['unit_organisasi'])->toBe(2)
        ->and($roomB['stats']['dapur'])->toBe(1);
});

test('allRooms tidak membocorkan room yang tidak dimiliki user', function () {
    $otherRoom = Room::factory()->create(['kode' => 'room-other', 'is_active' => true]);
    Berita::factory()->count(5)->create(['room_id' => $otherRoom->id]);

    $rooms = PortalController::allRooms($this->user);

    expect($rooms)->toHaveCount(2);
    foreach ($rooms as $room) {
        expect((string) $room['room']->id)->not->toBe((string) $otherRoom->id);
    }
});

test('allRooms kosong untuk user tanpa room', function () {
    $user = User::factory()->create(['role' => 'humas']);

    expect(PortalController::allRooms($user))->toBe([]);
});

test('portal mengirim data rooms ke view', function () {
    $response = $this->actingAs($this->user)
        ->get(route('portal'))
        ->assertOk();

    $rooms = $response->viewData('rooms');

    expect($rooms)->toHaveCount(2)
        ->and($rooms[0])->toHaveKeys(['room', 'modules', 'roles', 'stats']);
});

test('klik kartu room: switch mengubah active room dan konteks data', function () {
    Berita::factory()->draft()->create(['room_id' => $this->roomA->id, 'author_id' => $this->user->id]);
    Berita::factory()->draft()->create(['room_id' => $this->roomB->id, 'author_id' => $this->user->id]);

    $this->actingAs($this->user);

    // Sebelum switch: hanya data room A.
    expect(Berita::count())->toBe(1);

    // Simulasi klik kartu room B: POST ke endpoint switch yang sudah ada.
    $this->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect('/portal');

    $this->actingAs($this->user->fresh());

    // Sesudah switch: konteks data pindah ke room B.
    expect(Berita::count())->toBe(1)
        ->and((string) Berita::first()->room_id)->toBe((string) $this->roomB->id);
});

test('portal merender kartu tiap room: nama, kode, tipe, stats, modul, role', function () {
    Berita::factory()->count(2)->create(['room_id' => $this->roomA->id, 'author_id' => $this->user->id]);
    Pegawai::factory()->count(1)->create(['room_id' => $this->roomA->id]);
    Dapur::factory()->count(4)->create(['room_id' => $this->roomA->id]);
    UnitOrganisasi::factory()->count(6)->create(['room_id' => $this->roomA->id]);

    $response = $this->actingAs($this->user)
        ->get(route('portal'))
        ->assertOk()
        // Kartu: nama + kode + tipe_label tiap room.
        ->assertSee('Room Alpha')
        ->assertSee('Room Bravo')
        ->assertSee('room-a', false)
        ->assertSee('room-b', false)
        ->assertSee('Unit Usaha')
        // Stats room A tampil dengan angka per baris.
        ->assertSee('2</span> Berita', false)
        ->assertSee('1</span> Pegawai', false)
        ->assertSee('4</span> Dapur', false)
        ->assertSee('6</span> Unit', false)
        // Chip modul dan badge role per room.
        ->assertSee('>humas</span>', false)
        ->assertSee('admin_unit')
        // Klik kartu = form POST ke room.switch (tanpa route baru).
        ->assertSee('/room/switch', false)

        // Tiap kartu/opsi switcher membawa room_id room masing-masing.
        ->assertSee('value="'.$this->roomA->id.'"', false)
        ->assertSee('value="'.$this->roomB->id.'"', false);
});

test('kartu room aktif memakai penanda "Ruangan aktif", bukan is_active payload', function () {
    $this->actingAs($this->user)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Ruangan aktif');
});
