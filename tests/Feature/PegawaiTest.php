<?php

use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('public');
});

test('sdm dan admin bisa akses halaman index pegawai', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.sdm.pegawai.index'))
        ->assertOk();
})->with(['sdm', 'admin']);

test('pimpinan read-only boleh lihat index pegawai', function () {
    $user = User::factory()->create(['role' => 'pimpinan']);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.sdm.pegawai.index'))
        ->assertOk();
});

test('role lain tanpa izin module.pegawai mendapat 403 pada index pegawai', function (string $role) {
    $user = User::factory()->create(['role' => $role]);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.sdm.pegawai.index'))
        ->assertForbidden();
})->with(['humas', 'pengawas', 'kepala_dapur', 'mitra', 'organisasi']);

test('pimpinan tidak dapat create pegawai (403)', function () {
    $user = User::factory()->create(['role' => 'pimpinan']);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.sdm.pegawai.create'))
        ->assertForbidden();
});

test('sdm dapat membuat pegawai baru', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->post(route('ruang.sdm.pegawai.store'), [
            'nama' => 'Budi Santoso',
            'nip' => '198501010001',
            'jabatan' => 'Kepala Bagian SDM',
            'unit' => 'SDM',
            'status_kepegawaian' => 'pns',
            'email' => 'budi@example.com',
            'telepon' => '08123456789',
            'tanggal_masuk' => '2020-01-15',
            'user_id' => null,
        ])
        ->assertRedirect(route('ruang.sdm.pegawai.show', Pegawai::first()))
        ->assertSessionHas('status');

    expect(Pegawai::first()->nama)->toBe('Budi Santoso')
        ->and(Pegawai::first()->nip)->toBe('198501010001')
        ->and(Pegawai::first()->status_kepegawaian)->toBe('pns');
});

test('nip duplikat ditolak dengan pesan jelas', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    $this->seed(PermissionSeeder::class);
    Pegawai::factory()->create(['nip' => '198501010001']);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->post(route('ruang.sdm.pegawai.store'), [
            'nama' => 'Orang Lain',
            'nip' => '198501010001',
            'status_kepegawaian' => 'kontrak',
        ])
        ->assertSessionHasErrors('nip');
});

test('sdm dapat mengedit pegawai', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    $this->seed(PermissionSeeder::class);
    $pegawai = Pegawai::factory()->create(['nama' => 'Nama Lama']);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->put(route('ruang.sdm.pegawai.update', $pegawai), [
            'nama' => 'Nama Diperbarui',
            'nip' => $pegawai->nip,
            'status_kepegawaian' => $pegawai->status_kepegawaian,
        ])
        ->assertRedirect(route('ruang.sdm.pegawai.show', $pegawai));

    expect($pegawai->fresh()->nama)->toBe('Nama Diperbarui');
});

test('sdm dapat soft delete pegawai', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    $this->seed(PermissionSeeder::class);
    $pegawai = Pegawai::factory()->create();

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->delete(route('ruang.sdm.pegawai.destroy', $pegawai))
        ->assertRedirect(route('ruang.sdm.pegawai.index'));

    expect(Pegawai::where('id', $pegawai->id)->exists())->toBeFalse()
        ->and(Pegawai::withTrashed()->where('id', $pegawai->id)->exists())->toBeTrue();
});

test('index pegawai support filter status dan search nama', function () {
    $user = User::factory()->create(['role' => 'sdm']);
    $this->seed(PermissionSeeder::class);
    Pegawai::factory()->count(3)->create(['status_kepegawaian' => 'pns']);
    Pegawai::factory()->count(2)->create(['status_kepegawaian' => 'kontrak']);

    $response = $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.sdm.pegawai.index', ['status_kepegawaian' => 'pns']));

    $response->assertOk();
    expect($response->viewData('pegawais')->count())->toBe(3);
});
