<?php

use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Database\Seeders\RoomSeeder;
use Database\Seeders\UserRoomRoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user_room_roles menolak duplikat kombinasi user+room+module+role', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $room = Room::factory()->create();

    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    expect(UserRoomRole::query()->count())->toBe(1);

    // Kombinasi sama harus ditolak (composite primary key + unique constraint).
    expect(fn () => UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]))->toThrow(QueryException::class);
});

test('UserRoomRole memiliki relasi ke User dan Room', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    $room = Room::factory()->create();

    $row = UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'module_id' => 'sdm',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    expect((string) $row->user->id)->toBe((string) $user->id)
        ->and((string) $row->room->id)->toBe((string) $room->id);
});

test('User::roomRoles mengembalikan room dan role yang dimiliki user', function () {
    $user = User::factory()->create(['role' => 'organisasi']);
    $room = Room::factory()->create();

    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'module_id' => 'organisasi',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);

    $rooms = $user->roomRoles()->get();

    expect($rooms)->toHaveCount(1)
        ->and((string) $rooms->first()->id)->toBe((string) $room->id)
        ->and($rooms->first()->pivot->role)->toBe('admin_unit')
        ->and($rooms->first()->pivot->module_id)->toBe('organisasi');
});

test('seeder assign semua user existing ke unit-mbg dengan role sesuai divisi', function () {
    $this->seed(RoomSeeder::class);
    $this->seed(UserSeeder::class);
    $this->seed(UserRoomRoleSeeder::class);

    $room = Room::query()->where('kode', 'unit-mbg')->firstOrFail();

    // Setiap user yang punya pemetaan role mendapat satu baris di unit-mbg.
    $users = User::query()->get();
    foreach ($users as $user) {
        $count = UserRoomRole::query()
            ->where('user_id', $user->id)
            ->where('room_id', $room->id)
            ->count();

        expect($count)->toBe(1);
    }

    // Role mengikuti divisi: admin → superadmin.
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    expect($admin->roomRoles()->first()->pivot->role)->toBe('superadmin');

    // Idempotent: menjalankan lagi tidak menambah baris.
    $this->seed(UserRoomRoleSeeder::class);
    expect(UserRoomRole::query()->count())->toBe($users->count());
});
