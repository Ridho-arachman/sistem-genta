<?php

use App\Models\Berita;
use App\Models\Dapur;
use App\Models\Pegawai;
use App\Models\Room;
use App\Models\UnitOrganisasi;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    Log::spy();

    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->beritaA = Berita::factory()->draft()->create(['room_id' => $this->roomA->id]);
    $this->beritaB = Berita::factory()->draft()->create(['room_id' => $this->roomB->id]);
});

/**
 * Beri user satu baris matriks 4D (user + room + module + role).
 */
function grantRoomRole(User $user, Room $room, string $module, string $role, bool $isActive = true): void
{
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'module_id' => $module,
        'role' => $role,
        'is_active' => $isActive,
    ]);
}

// ==================== (a) viewAny cek room_id match active room ====================

test('viewAny: user dengan grant viewer di module humas pada active room boleh lihat daftar', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'viewer');
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('viewAny', Berita::class))->toBeTrue();
});

test('viewAny: false kalau active room bukan room tempat user punya grant', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'viewer');
    $user->setActiveRoom($this->roomA->id);

    // Active room dipindah ke room tanpa grant (simulasi switch tanpa izin).
    $user->forceFill(['active_room_id' => $this->roomB->id])->saveQuietly();

    expect($user->can('viewAny', Berita::class))->toBeFalse();
});

test('viewAny: false kalau modul grant tidak cocok (humas hanya untuk berita)', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    grantRoomRole($user, $this->roomA, 'sdm', 'admin_unit');
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('viewAny', Berita::class))->toBeFalse();
});

// ==================== (b) editor room A tidak bisa edit data room B ====================

test('editor di room A tidak bisa edit/view/delete berita room B (403 level policy)', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'editor');
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('view', $this->beritaB))->toBeFalse()
        ->and($user->can('update', $this->beritaB))->toBeFalse()
        ->and($user->can('delete', $this->beritaB))->toBeFalse();
});

test('viewer di room A tetap tidak bisa edit berita room A sendiri via route (403)', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'viewer');
    $user->setActiveRoom($this->roomA->id);

    $this->actingAs($user)
        ->get(route('humas.berita.edit', $this->beritaA))
        ->assertStatus(403);
});

test('editor di room A bisa edit berita room A sendiri', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'editor');
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('update', $this->beritaA))->toBeTrue();
});

// ==================== (c) superadmin bypass semua cek policy + jejak audit ====================

test('superadmin (role admin) tanpa baris user_room_roles dan tanpa active room bypass semua cek, tercatat audit', function () {
    $admin = User::factory()->admin()->create();
    $admin->forceFill(['active_room_id' => null])->saveQuietly();

    expect($admin->can('viewAny', Berita::class))->toBeTrue()
        ->and($admin->can('view', $this->beritaB))->toBeTrue()
        ->and($admin->can('create', Berita::class))->toBeTrue()
        ->and($admin->can('update', $this->beritaB))->toBeTrue()
        ->and($admin->can('delete', $this->beritaB))->toBeTrue();

    Log::shouldHaveReceived('info')
        ->withArgs(fn ($message) => $message === 'Policy bypass: superadmin melewati cek policy room-scoped')
        ->atLeast()->once();
});

test('superadmin via baris user_room_roles aktif juga bypass semua cek, tercatat audit', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    grantRoomRole($user, $this->roomA, 'sdm', 'superadmin');
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('viewAny', Berita::class))->toBeTrue()
        ->and($user->can('update', $this->beritaB))->toBeTrue()
        ->and($user->can('delete', $this->beritaB))->toBeTrue();

    Log::shouldHaveReceived('info')
        ->withArgs(fn ($message) => $message === 'Policy bypass: superadmin melewati cek policy room-scoped')
        ->atLeast()->once();
});

test('baris user_room_roles superadmin non-aktif tidak dianggap superadmin', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    grantRoomRole($user, $this->roomA, 'sdm', 'superadmin', false);
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('viewAny', Berita::class))->toBeFalse();

    Log::shouldNotHaveReceived('info');
});

// ==================== (d) fail-closed tanpa baris user_room_roles ====================

test('user tanpa baris user_room_roles sama sekali tidak boleh apa pun (fail-closed)', function () {
    $user = User::factory()->create(['role' => 'humas']);

    expect($user->can('viewAny', Berita::class))->toBeFalse()
        ->and($user->can('create', Berita::class))->toBeFalse()
        ->and($user->can('update', $this->beritaA))->toBeFalse()
        ->and($user->can('delete', $this->beritaA))->toBeFalse();
});

test('baris user_room_roles non-aktif tidak memberi izin (fail-closed)', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'admin_unit', false);
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('viewAny', Berita::class))->toBeFalse()
        ->and($user->can('update', $this->beritaA))->toBeFalse();
});

test('user dengan grant tapi tanpa active room tidak boleh apa pun (fail-closed)', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'admin_unit');
    $user->forceFill(['active_room_id' => null])->saveQuietly();

    expect($user->can('viewAny', Berita::class))->toBeFalse()
        ->and($user->can('create', Berita::class))->toBeFalse();
});

test('hierarki role: admin_unit mencakup hak editor dan viewer', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'admin_unit');
    $user->setActiveRoom($this->roomA->id);

    expect($user->can('viewAny', Berita::class))->toBeTrue()
        ->and($user->can('create', Berita::class))->toBeTrue()
        ->and($user->can('delete', $this->beritaA))->toBeTrue();
});

// ==================== (e) switch room: user bisa edit di room B setelah switch ====================

test('user dengan grant cocok di room B bisa edit berita room B setelah switch active room', function () {
    $user = User::factory()->create(['role' => 'humas']);
    grantRoomRole($user, $this->roomA, 'humas', 'viewer');
    grantRoomRole($user, $this->roomB, 'humas', 'editor');
    $user->setActiveRoom($this->roomA->id);

    // Sebelum switch: data room B di luar active room -> ditolak.
    expect($user->can('update', $this->beritaB))->toBeFalse();

    // Sesudah switch ke room B: grant editor di room B berlaku.
    expect($user->setActiveRoom($this->roomB->id))->toBeTrue();
    expect($user->can('update', $this->beritaB))->toBeTrue()
        ->and($user->can('delete', $this->beritaB))->toBeFalse() // editor < admin_unit
        ->and($user->can('update', $this->beritaA))->toBeFalse(); // data di luar active room
});

// ==================== helper canInRoom + policy lain (pegawai, unit organisasi, dapur) ====================

test('helper canInRoom dipakai policy lain: pegawai (sdm) & unit organisasi (organisasi) room-scoped', function () {
    $sdm = User::factory()->create(['role' => 'sdm']);
    grantRoomRole($sdm, $this->roomA, 'sdm', 'admin_unit');
    $sdm->setActiveRoom($this->roomA->id);

    expect($sdm->can('viewAny', Pegawai::class))->toBeTrue()
        ->and($sdm->can('viewAny', UnitOrganisasi::class))->toBeFalse();

    $organisasi = User::factory()->create(['role' => 'organisasi']);
    grantRoomRole($organisasi, $this->roomA, 'organisasi', 'viewer');
    $organisasi->setActiveRoom($this->roomA->id);

    expect($organisasi->can('viewAny', UnitOrganisasi::class))->toBeTrue()
        ->and($organisasi->can('create', UnitOrganisasi::class))->toBeFalse(); // viewer < editor
});

test('DapurPolicy tetap hormati izin dapur user + matriks room (fail-closed tanpa grant)', function () {
    Permission::firstOrCreate(['name' => 'module.dapur', 'guard_name' => 'web']);

    $kepala = User::factory()->create(['role' => 'kepala_dapur']);
    $kepala->givePermissionTo('module.dapur');
    $kepala->setActiveRoom($this->roomA->id);

    // Punya permission module.dapur tapi tanpa baris user_room_roles -> tetap 403.
    expect($kepala->can('viewAny', Dapur::class))->toBeFalse();

    grantRoomRole($kepala, $this->roomA, 'dapur', 'viewer');

    expect($kepala->fresh()->can('viewAny', Dapur::class))->toBeTrue();
});
