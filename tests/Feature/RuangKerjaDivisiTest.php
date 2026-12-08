<?php

use App\Models\Berita;
use App\Models\Dapur;
use App\Models\Organisasi;
use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

test('role divisi login via web diarahkan ke ruang kerja divisi-nya', function (string $role) {
    User::factory()->create([
        'role' => $role,
        'email' => $role.'@test.com',
        'password' => bcrypt('password123'),
    ]);

    $this->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->post(route('login'), ['email' => $role.'@test.com', 'password' => 'password123'])
        ->assertRedirect(route('ruang.show', ['divisi' => $role]));
})->with(['humas', 'sdm', 'organisasi', 'mitra']);

test('role divisi boleh akses ruang kerja divisi sendiri', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => $role]))
        ->assertOk()
        ->assertSee(ucfirst($role));
})->with(['humas', 'sdm', 'organisasi', 'mitra']);

test('role divisi tidak boleh akses ruang kerja divisi lain (403)', function () {
    $humas = User::factory()->create(['role' => 'humas']);
    $sdm = User::factory()->create(['role' => 'sdm']);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($humas)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => 'sdm']))
        ->assertForbidden();

    $this->actingAs($sdm)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => 'humas']))
        ->assertForbidden();
});

test('admin boleh akses semua ruang kerja divisi', function (string $divisi) {
    $admin = User::factory()->admin()->create();
    $this->seed(PermissionSeeder::class);

    $this->actingAs($admin)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => $divisi]))
        ->assertOk();
})->with(['humas', 'sdm', 'organisasi', 'mitra']);

test('pimpinan diweb ditolak akses ruang divisi (403)', function () {
    $user = User::factory()->create(['role' => 'pimpinan']);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => 'humas']))
        ->assertForbidden();
});

test('kartu ringkasan ditampilkan sesuai izin modul divisi', function () {
    $humas = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    Berita::factory()->count(2)->create(['created_by' => $humas->id, 'status' => 'draft']);
    Berita::factory()->create(['created_by' => $humas->id, 'status' => 'diterbitkan']);

    $response = $this->actingAs($humas)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => 'humas']));

    $response->assertOk()
        ->assertSee('Berita Draft')
        ->assertSee('2')
        ->assertDontSee('Pegawai')
        ->assertDontSee('Unit Organisasi')
        ->assertDontSee('Dapur Terdaftar');
});

test('kartu ringkasan hitungan denganCount benar untuk setiap divisi', function (string $role, string $model, int $count) {
    $user = User::factory()->create(['role' => $role]);
    $this->seed(PermissionSeeder::class);

    $model::factory()->count($count)->create(['created_by' => $user->id]);

    $response = $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => $role]));

    $response->assertOk()->assertSee((string) $count);
})->with([
    'humas berita' => ['humas', Berita::class, 3],
    'sdm pegawai' => ['sdm', Pegawai::class, 2],
    'organisasi organisasi' => ['organisasi', Organisasi::class, 1],
]);

test('kartu dapur terdaftar hitungan denganCount', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);
    $this->seed(PermissionSeeder::class);
    Dapur::factory()->count(4)->create();

    $response = $this->actingAs($mitra)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => 'mitra']));

    $response->assertOk()->assertSee('Dapur Terdaftar')->assertSee('4');
});

test('admin melihat semua kartu ringkasan', function () {
    $admin = User::factory()->admin()->create();
    $this->seed(PermissionSeeder::class);
    Berita::factory()->count(1)->create(['created_by' => $admin->id, 'status' => 'draft']);
    Pegawai::factory()->count(1)->create(['created_by' => $admin->id]);
    Organisasi::factory()->count(1)->create(['created_by' => $admin->id]);
    Dapur::factory()->count(1)->create();

    $response = $this->actingAs($admin)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.show', ['divisi' => 'humas']));

    $response->assertOk()
        ->assertSee('Berita Draft')
        ->assertSee('Pegawai')
        ->assertSee('Unit Organisasi')
        ->assertSee('Dapur Terdaftar');
});
