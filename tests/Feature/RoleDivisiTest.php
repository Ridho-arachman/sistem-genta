<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/**
 * @return array<string, mixed>
 */
function snapshotPermissionState(): array
{
    return [
        'permissions' => Permission::query()->orderBy('name')->pluck('name')->all(),
        'roles' => Role::query()->orderBy('name')->pluck('name')->all(),
        'mapping' => collect(PermissionSeeder::ROLE_PERMISSIONS)
            ->map(fn (array $permissions, string $role) => Role::findByName($role, 'web')
                ->permissions->pluck('name')->sort()->values()->all())
            ->all(),
    ];
}

test('permission seeder is idempotent', function () {
    $this->seed(PermissionSeeder::class);
    $first = snapshotPermissionState();

    $this->seed(PermissionSeeder::class);

    expect(snapshotPermissionState())->toBe($first);
});

test('division roles and module permissions are seeded with web guard', function () {
    $this->seed(PermissionSeeder::class);

    foreach (['humas', 'sdm', 'organisasi', 'mitra'] as $role) {
        expect(Role::where('name', $role)->where('guard_name', 'web')->exists())->toBeTrue();
    }

    expect(Permission::query()
        ->whereIn('name', ['module.berita', 'module.pegawai', 'module.organisasi'])
        ->where('guard_name', 'web')
        ->count())->toBe(3);
});

test('division roles receive their mapped module permissions', function (string $role, array $permissions) {
    $this->seed(PermissionSeeder::class);

    expect(Role::findByName($role, 'web')->permissions->pluck('name')->sort()->values()->all())
        ->toBe($permissions);
})->with([
    'humas' => ['humas', ['module.berita']],
    'sdm' => ['sdm', ['module.pegawai']],
    'organisasi' => ['organisasi', ['module.organisasi']],
    'mitra' => ['mitra', ['module.dapur']],
]);

test('seeder syncs existing users to their role permissions including new division roles', function () {
    $this->seed(PermissionSeeder::class);

    $admin = User::factory()->admin()->create();
    $humas = User::factory()->create(['role' => 'humas']);

    $this->seed(PermissionSeeder::class);

    expect($admin->fresh()->getModulePermissions())->toContain('module.users')
        ->and($humas->fresh()->getModulePermissions())->toBe(['module.berita']);
});

test('division role helpers identify each role', function () {
    foreach (User::DIVISI_ROLES as $role) {
        $user = User::factory()->make(['role' => $role]);

        expect($user->isDivisi())->toBeTrue();
    }

    expect(User::factory()->make(['role' => 'humas'])->isHumas())->toBeTrue()
        ->and(User::factory()->make(['role' => 'sdm'])->isSdm())->toBeTrue()
        ->and(User::factory()->make(['role' => 'organisasi'])->isOrganisasi())->toBeTrue()
        ->and(User::factory()->make(['role' => 'mitra'])->isMitra())->toBeTrue()
        ->and(User::factory()->make(['role' => 'admin'])->isDivisi())->toBeFalse()
        ->and(User::factory()->make(['role' => 'admin'])->isHumas())->toBeFalse();
});

test('division users are rejected on mobile and allowed on web', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($user)
        ->get(route('portal'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->actingAs($user)
        ->get(route('portal'))
        ->assertOk();
})->with(['humas', 'sdm', 'organisasi', 'mitra']);

test('division user can log in via web but not mobile', function () {
    User::factory()->create([
        'role' => 'humas',
        'email' => 'humas@test.com',
        'password' => bcrypt('password123'),
    ]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->post(route('login'), ['email' => 'humas@test.com', 'password' => 'password123'])
        ->assertSessionHasErrors('email');

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->post(route('login'), ['email' => 'humas@test.com', 'password' => 'password123'])
        ->assertRedirect(route('ruang.show', ['divisi' => 'humas']));

    $this->get(route('dashboard'))->assertRedirect(route('portal'));
});

test('existing role platform rules are unchanged', function (string $role, string $userAgent, string $route) {
    $user = User::factory()->create(['role' => $role]);

    $this->withHeaders(['User-Agent' => $userAgent])
        ->actingAs($user)
        ->get(route($route))
        ->assertOk();
})->with([
    'admin web' => ['admin', 'Mozilla/5.0', 'portal'],
    'pimpinan web' => ['pimpinan', 'Mozilla/5.0', 'portal'],
    'pengawas mobile' => ['pengawas', 'GentaCapacitor', 'pengawas.dashboard'],
    'kepala dapur mobile' => ['kepala_dapur', 'GentaCapacitor', 'kepala-dapur.dashboard'],
]);

test('admin and pimpinan are still rejected on mobile', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($user)
        ->get(route('portal'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
})->with(['admin', 'pimpinan']);

test('role middleware accepts new division roles and the divisi alias', function () {
    Route::middleware('role:humas')->get('/_test/humas-gate', fn () => 'ok');
    Route::middleware('role:divisi')->get('/_test/divisi-gate', fn () => 'ok');

    $humas = User::factory()->create(['role' => 'humas']);
    $sdm = User::factory()->create(['role' => 'sdm']);

    $this->actingAs($humas)->get('/_test/humas-gate')->assertOk();
    $this->actingAs($humas)->get('/_test/divisi-gate')->assertOk();
    $this->actingAs($sdm)->get('/_test/divisi-gate')->assertOk();
    $this->actingAs($sdm)->get('/_test/humas-gate')->assertForbidden();
});

test('divisi alias rejects non division roles', function () {
    Route::middleware('role:divisi')->get('/_test/divisi-only', fn () => 'ok');

    $this->actingAs(User::factory()->admin()->create())
        ->get('/_test/divisi-only')
        ->assertForbidden();
});
