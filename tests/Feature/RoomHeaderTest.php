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

    $this->multiRoomUser = User::factory()->create(['role' => 'humas']);
    foreach ([$this->roomA, $this->roomB] as $room) {
        UserRoomRole::query()->create([
            'user_id' => $this->multiRoomUser->id,
            'room_id' => $room->id,
            'module_id' => 'humas',
            'role' => 'admin_unit',
            'is_active' => true,
        ]);
    }
    $this->multiRoomUser->setActiveRoom($this->roomA->id);

    $this->singleRoomUser = User::factory()->create(['role' => 'sdm']);
    UserRoomRole::query()->create([
        'user_id' => $this->singleRoomUser->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'sdm',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
    $this->singleRoomUser->setActiveRoom($this->roomA->id);

    $this->noRoomUser = User::factory()->create(['role' => 'humas']);
    $this->noRoomUser->forceFill(['active_room_id' => null])->saveQuietly();
});

test('header memuat nama dan kode room aktif untuk user multi-room', function () {
    $this->actingAs($this->multiRoomUser)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Unit: Room Alpha')
        ->assertSee('room-a', false)
        // Dropdown switcher tersedia: ada form POST ke room.switch.
        ->assertSee('/room/switch', false);
});

test('user multi-room melihat form switch untuk room lain', function () {
    $response = $this->actingAs($this->multiRoomUser)
        ->get(route('portal'))
        ->assertOk();

    // Kedua room tampil sebagai opsi switch.
    expect($response->getContent())
        ->toContain('Room Alpha')
        ->toContain('Room Bravo');
});

test('user non-admin dengan 1 room memunculkan badge read-only, bukan dropdown', function () {
    $this->actingAs($this->singleRoomUser)
        ->get(route('portal'))
        ->assertOk()
        // Scope header (bukan seluruh halaman): kartu room #85 memang
        // memakai POST ke room.switch, jadi assertion whole-page soal
        // /room/switch sudah tidak berlaku — yang diuji di sini hanya
        // perilaku header: badge read-only tampil, trigger dropdown tidak.
        ->assertSee('Unit: Room Alpha')
        ->assertDontSee('Ganti ruangan aktif');
});

test('user tanpa active room memunculkan link ke room.select bukan switcher', function () {
    // room.select dikecualikan dari redirect middleware, jadi aman dirender.
    $this->actingAs($this->noRoomUser)
        ->get(route('room.select'))
        ->assertOk()
        ->assertSee('Pilih Unit')
        ->assertDontSee('/room/switch', false);
});

test('guest tidak memunculkan switcher: dialihkan ke login pada halaman portal', function () {
    $this->get(route('portal'))
        ->assertRedirect(route('login'));
});

// Catatan: render <x-portal-header /> sebagai guest TIDAK bisa diuji di sini —
// pre-existing gap: PortalController::allowedModules() melempar TypeError saat
// $user null (bagian modul header, sebelum kode room switcher). Di luar cakupan #84.

test('setelah switch, header menampilkan room baru (context RoomScope berubah)', function () {
    Berita::factory()->draft()->create(['room_id' => $this->roomA->id, 'author_id' => $this->multiRoomUser->id]);
    Berita::factory()->draft()->create(['room_id' => $this->roomB->id, 'author_id' => $this->multiRoomUser->id]);

    $this->actingAs($this->multiRoomUser);
    expect(Berita::count())->toBe(1);

    $this->post(route('room.switch'), ['room_id' => (string) $this->roomB->id])
        ->assertRedirect('/portal');

    $this->actingAs($this->multiRoomUser->fresh());

    // Data mengikuti room baru...
    expect(Berita::count())->toBe(1)
        ->and((string) Berita::first()->room_id)->toBe((string) $this->roomB->id);

    // ...dan header memuat room baru.
    $this->get(route('portal'))
        ->assertOk()
        ->assertSee('Unit: Room Bravo')
        ->assertSee('room-b', false);
});

test('admin dengan 1 room tetap melihat switcher (bukan badge read-only)', function () {
    $admin = User::factory()->admin()->create();
    UserRoomRole::query()->create([
        'user_id' => $admin->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'users',
        'role' => 'superadmin',
        'is_active' => true,
    ]);
    $admin->setActiveRoom($this->roomA->id);

    $this->actingAs($admin)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Ganti ruangan aktif')
        ->assertSee('Unit: Room Alpha')
        ->assertSee('/room/switch', false);
});
