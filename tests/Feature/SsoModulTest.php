<?php

use App\Http\Controllers\AdminController;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach ([
        'module.users',
        'module.dapur',
        'module.cctv',
        'module.cctv_anomalies',
        'module.reports',
        'module.settings',
    ] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }
});

function makeUser(string $role, ?array $permissions = null): User
{
    $user = User::factory()->create(['role' => $role]);

    $permissions ??= match ($role) {
        'admin' => [
            'module.users',
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
            'module.settings',
        ],
        'pimpinan' => [
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
        ],
        'pengawas' => ['module.reports'],
        'kepala_dapur' => ['module.dapur', 'module.cctv', 'module.settings'],
        default => [],
    };

    $user->syncPermissions($permissions);

    return $user;
}

test('portal requires authentication', function () {
    $this->get(route('portal'))
        ->assertRedirect(route('login'));
});

test('portal shows only permitted module cards', function () {
    $user = makeUser('pimpinan');

    $this->actingAs($user)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Dapur')
        ->assertSee('CCTV')
        ->assertSee('Laporan Anomali CCTV')
        ->assertSee('Laporan & Inspeksi')
        ->assertDontSee('Manajemen Pengguna')
        ->assertDontSee('Pengaturan');
});

test('portal shows empty state when user has no modules', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Tidak ada modul yang diizinkan');
});

test('user without admin role cannot access admin users route', function () {
    $user = makeUser('pimpinan');

    $this->actingAs($user)
        ->get(route('admin.users'))
        ->assertStatus(403);
});

test('admin can access users route', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('admin.users'))
        ->assertOk();
});

test('admin can access dapur route', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('admin.dapurs.index'))
        ->assertOk();
});

test('admin can access cctv route', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('admin.cctvs.index'))
        ->assertOk();
});

test('admin can access cctv anomalies route', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('admin.cctv-anomalies.index'))
        ->assertOk();
});

test('admin can access laporan route', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('admin.laporan.index'))
        ->assertOk();
});

test('admin can access settings route', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('admin.settings'))
        ->assertOk();
});

test('pimpinan can access read/export modules', function () {
    $user = makeUser('pimpinan');
    // Pintu DapurController fail-closed lewat matriks 4D (issue #87).
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'dapur',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $user->setActiveRoom(Room::ensureDefaultId());

    $this->actingAs($user)
        ->get(route('pimpinan.dapurs.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('pimpinan.cctvs.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('pimpinan.laporan.index'))
        ->assertOk();
});

test('pimpinan cannot access manajemen pengguna (no permission)', function () {
    $user = makeUser('pimpinan');

    $this->actingAs($user)
        ->get(route('admin.users'))
        ->assertStatus(403);
});

test('user with no permissions gets fail-closed (no module cards)', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Tidak ada modul yang diizinkan');
});

test('dashboard redirects web users to portal', function () {
    $user = makeUser('admin');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('portal'));
});

test('guard last user admin rejects removing module.users from sole holder', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $admin->syncPermissions(['module.users']);
    User::query()->where('id', '!=', $admin->id)->delete();

    $method = new ReflectionMethod(AdminController::class, 'guardLastUserAdmin');
    $method->setAccessible(true);

    try {
        $method->invoke(new AdminController, $admin, []);
        $this->fail('Expected ValidationException to be thrown.');
    } catch (ValidationException $e) {
        $this->assertArrayHasKey('permissions', $e->errors());
    }
});
