<?php

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function () {
    Log::spy();

    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->userA = User::factory()->create(['role' => 'humas']);
    $this->userB = User::factory()->create(['role' => 'humas']);

    foreach ([[$this->userA, $this->roomA], [$this->userB, $this->roomB]] as [$user, $room]) {
        UserRoomRole::query()->create([
            'user_id' => $user->id,
            'room_id' => $room->id,
            'module_id' => 'humas',
            'role' => 'admin_unit',
            'is_active' => true,
        ]);
        $user->setActiveRoom($room->id);
    }

    $this->beritaA = Berita::factory()->draft()->create(['room_id' => $this->roomA->id, 'author_id' => $this->userA->id]);
    $this->beritaB = Berita::factory()->draft()->create(['room_id' => $this->roomB->id, 'author_id' => $this->userB->id]);
});

test('user non-superadmin dengan active_room_id X hanya melihat data room X', function () {
    $this->actingAs($this->userA);

    $rooms = $this->userA->availableRooms();
    expect($rooms)->toHaveCount(1)
        ->and((string) $rooms->first()->id)->toBe((string) $this->roomA->id);

    $beritas = Berita::all();
    expect($beritas)->toHaveCount(1)
        ->and((string) $beritas->first()->id)->toBe((string) $this->beritaA->id);
});

test('user room A tidak bisa lihat data room B via URL langsung', function () {
    $this->actingAs($this->userA);

    // Berita room B tidak terlihat → route model binding gagal.
    $this->get(route('humas.berita.show', $this->beritaB))->assertNotFound();

    // Edit juga ditolak.
    $this->get(route('humas.berita.edit', $this->beritaB))->assertNotFound();
});

test('superadmin bisa melihat data semua room (bypass) dan tercatat audit', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    expect(Berita::count())->toBe(2);

    // Bypass tercatat di log audit.
    Log::shouldHaveReceived('info')
        ->withArgs(fn ($message) => $message === 'RoomScope bypass: superadmin query lintas room')
        ->atLeast()->once();
});

test('superadmin via baris user_room_roles superadmin juga bypass', function () {
    $superUnit = User::factory()->create(['role' => 'sdm']);

    UserRoomRole::query()->create([
        'user_id' => $superUnit->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'sdm',
        'role' => 'superadmin',
        'is_active' => true,
    ]);
    $superUnit->setActiveRoom($this->roomA->id);

    $this->actingAs($superUnit);

    expect(Berita::count())->toBe(2);
});

test('withoutRoomScope mengembalikan semua baris untuk query internal', function () {
    $this->actingAs($this->userA);

    expect(Berita::withoutRoomScope()->count())->toBe(2)
        ->and(Berita::withRoomScope($this->roomB->id)->count())->toBe(1);
});

test('user tanpa active room tidak melihat baris apa pun (fail-closed)', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $user->forceFill(['active_room_id' => null])->saveQuietly();

    $this->actingAs($user);

    expect(Berita::count())->toBe(0);
});
