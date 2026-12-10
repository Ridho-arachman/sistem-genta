<?php

use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->userWithRoom = User::factory()->create(['role' => 'humas']);
    UserRoomRole::query()->create([
        'user_id' => $this->userWithRoom->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
    $this->userWithRoom->setActiveRoom($this->roomA->id);

    $this->userNoRoom = User::factory()->create(['role' => 'humas']);
    $this->userNoRoom->forceFill(['active_room_id' => null])->saveQuietly();
});

test('user tanpa active_room_id diarahkan ke /room/select', function () {
    $this->actingAs($this->userNoRoom)
        ->get(route('portal'))
        ->assertRedirect(route('room.select'));
});

test('user dengan active_room_id tetap lanjut', function () {
    $this->actingAs($this->userWithRoom)
        ->get(route('portal'))
        ->assertOk();
});

test('akses ?room=<id tanpa akses> ditolak 403', function () {
    $this->actingAs($this->userWithRoom)
        ->get(route('portal', ['room' => (string) $this->roomB->id]))
        ->assertForbidden();
});

test('akses ?room=<id dimiliki> lolos', function () {
    $this->actingAs($this->userWithRoom)
        ->get(route('portal', ['room' => (string) $this->roomA->id]))
        ->assertOk();
});

test('user tanpa active room tetap bisa membuka halaman room.select (tidak redirect loop)', function () {
    $this->actingAs($this->userNoRoom)
        ->get(route('room.select'))
        ->assertOk();
});

test('semua route protected punya middleware room.context', function () {
    // gatherMiddleware() bisa meng-instansiasi controller (middleware controller),
    // jadi login dulu agar constructor tidak abort.
    $this->actingAs(User::factory()->admin()->create());

    $missing = [];
    foreach (Route::getRoutes()->getRoutes() as $route) {
        $name = $route->getName();
        if (! $name) {
            continue;
        }

        $middleware = $route->gatherMiddleware();

        // Hanya route ber-auth (grup terlindungi) yang wajib punya room.context.
        if (! in_array('auth', $middleware, true)) {
            continue;
        }

        if (! in_array('room.context', $middleware, true)) {
            $missing[] = $name;
        }
    }

    expect($missing)->toBe([]);
});

test('superadmin (admin) tanpa active room tetap lanjut', function () {
    $admin = User::factory()->admin()->create();
    $admin->forceFill(['active_room_id' => null])->saveQuietly();

    $this->actingAs($admin)
        ->get(route('portal'))
        ->assertOk();
});

test('room.select aman untuk room berparent (tidak lazy-loading violation)', function () {
    $parent = Room::factory()->create(['kode' => 'unit-induk', 'nama' => 'Unit Induk', 'is_active' => true]);
    $child = Room::factory()->create(['kode' => 'cabang-anak', 'nama' => 'Cabang Anak', 'parent_id' => $parent->id, 'is_active' => true]);

    $user = User::factory()->create(['role' => 'humas']);
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $child->id,
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
    $user->setActiveRoom($child->id);

    // Akan melempar LazyLoadingViolationException kalau parent tidak di-eager-load.
    $this->actingAs($user)
        ->get(route('room.select'))
        ->assertOk()
        ->assertSee('Unit Induk', false)
        ->assertSee('Cabang Anak', false);
});
