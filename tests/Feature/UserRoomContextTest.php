<?php

use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'unit-mbg', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'cabang-serang', 'is_active' => true]);
});

test('activeRoom null saat user belum punya active_room_id', function () {
    // UserFactory otomatis isi active_room_id default; kosongkan eksplisit untuk skenario ini.
    $user = User::factory()->create(['role' => 'humas']);
    $user->forceFill(['active_room_id' => null])->saveQuietly();

    expect($user->activeRoom)->toBeNull()
        ->and($user->active_room_id)->toBeNull();
});

test('activeRoom mengembalikan model Room setelah active_room_id di-set', function () {
    $user = User::factory()->create(['role' => 'humas', 'active_room_id' => $this->roomA->id]);

    expect($user->activeRoom)->not->toBeNull()
        ->and((string) $user->activeRoom->id)->toBe((string) $this->roomA->id);
});

test('setActiveRoom berhasil untuk room yang dimiliki user', function () {
    $user = User::factory()->create(['role' => 'humas']);

    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    expect($user->setActiveRoom($this->roomA->id))->toBeTrue()
        ->and((string) $user->fresh()->active_room_id)->toBe((string) $this->roomA->id);
});

test('setActiveRoom gagal untuk room tanpa akses', function () {
    $user = User::factory()->create(['role' => 'humas', 'active_room_id' => $this->roomA->id]);

    // User hanya punya akses ke roomA; roomB tidak boleh bisa di-set.
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    expect($user->setActiveRoom($this->roomB->id))->toBeFalse()
        ->and((string) $user->fresh()->active_room_id)->toBe((string) $this->roomA->id);
});

test('setActiveRoom gagal jika baris user_room_roles tidak aktif', function () {
    $user = User::factory()->create(['role' => 'humas']);

    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'viewer',
        'is_active' => false,
    ]);

    expect($user->setActiveRoom($this->roomA->id))->toBeFalse();
});

test('availableRooms hanya berisi room dengan akses aktif', function () {
    $user = User::factory()->create(['role' => 'humas']);

    // Akses aktif ke roomA.
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    // Akses nonaktif ke roomB.
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomB->id,
        'module_id' => 'humas',
        'role' => 'viewer',
        'is_active' => false,
    ]);

    $rooms = $user->availableRooms();

    expect($rooms)->toHaveCount(1)
        ->and((string) $rooms->first()->id)->toBe((string) $this->roomA->id);
});

test('login set default active_room_id ke room pertama yang dimiliki user', function () {
    $user = User::factory()->create([
        'email' => 'roomuser@example.com',
        'password' => bcrypt('password123'),
        'role' => 'humas',
        'active_room_id' => null,
    ]);

    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    $this->post(route('login'), [
        'email' => 'roomuser@example.com',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    expect((string) $user->fresh()->active_room_id)->toBe((string) $this->roomA->id);
});

test('login tidak mengubah active_room_id yang sudah ada', function () {
    $user = User::factory()->create([
        'email' => 'roomuser2@example.com',
        'password' => bcrypt('password123'),
        'role' => 'humas',
        'active_room_id' => $this->roomB->id,
    ]);

    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    $this->post(route('login'), [
        'email' => 'roomuser2@example.com',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    expect((string) $user->fresh()->active_room_id)->toBe((string) $this->roomB->id);
});

test('login user tanpa akses room tetap berhasil dengan active_room_id null', function () {
    $user = User::factory()->create([
        'email' => 'noroom@example.com',
        'password' => bcrypt('password123'),
        'role' => 'humas',
    ]);
    $user->forceFill(['active_room_id' => null])->saveQuietly();

    $this->post(route('login'), [
        'email' => 'noroom@example.com',
        'password' => 'password123',
    ])->assertRedirect(route('dashboard'));

    expect($user->fresh()->active_room_id)->toBeNull();
});
