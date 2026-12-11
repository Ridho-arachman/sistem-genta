<?php

use App\Models\Dapur;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/**
 * Mitra dengan grant matriks 4D dapur/editor di room aktif — izin create
 * DapurPolicy kini fail-closed, jadi store butuh grant ini (seeder produksi
 * memberi mitra dapur/editor + permission module.dapur).
 */
function makeMitra(): User
{
    $mitra = User::factory()->create(['role' => 'mitra']);
    $mitra->givePermissionTo(Permission::firstOrCreate(['name' => 'module.dapur', 'guard_name' => 'web']));
    UserRoomRole::query()->create([
        'user_id' => $mitra->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'dapur',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $mitra->setActiveRoom(Room::ensureDefaultId());

    return $mitra;
}

test('mitra bisa lihat halaman index dapur miliknya', function () {
    $mitra = makeMitra();
    Dapur::factory()->count(3)->create(['mitra_id' => $mitra->id]);
    Dapur::factory()->create(['mitra_id' => null]);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.index'))
        ->assertOk()
        ->assertSee('Daftar Dapur');
});

test('mitra tanpa grant dapur/editor tidak bisa membuat dapur via route (403 fail-closed)', function () {
    Permission::firstOrCreate(['name' => 'module.dapur', 'guard_name' => 'web']);
    $mitra = User::factory()->create(['role' => 'mitra']);
    $mitra->givePermissionTo('module.dapur');

    // Punya permission module.dapur tapi tanpa baris user_room_roles dapur/editor
    // di room aktif -> tetap fail-closed.
    $this->actingAs($mitra)
        ->post(route('mitra.dapurs.store'), [
            'nama' => 'Dapur Tanpa Grant',
            'kecamatan' => 'Kecamatan A',
            'kabupaten_kota' => 'Kota Serang',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('dapurs', ['nama' => 'Dapur Tanpa Grant']);
});

test('mitra tidak bisa akses dapur bukan miliknya', function () {
    $mitra = makeMitra();
    $dapurLain = Dapur::factory()->create(['mitra_id' => User::factory()->create(['role' => 'mitra'])->id]);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.show', $dapurLain))
        ->assertForbidden();
});

test('mitra bisa membuat dapur baru', function () {
    $mitra = makeMitra();

    $this->actingAs($mitra)
        ->post(route('mitra.dapurs.store'), [
            'nama' => 'Dapur Mitra Baru',
            'alamat' => 'Jl. Raya No. 1',
            'map_embed_url' => null,
            'kecamatan' => 'Kecamatan A',
            'kabupaten_kota' => 'Kota Serang',
        ])
        ->assertRedirect(route('mitra.dapurs.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('dapurs', [
        'nama' => 'Dapur Mitra Baru',
        'mitra_id' => $mitra->id,
        'status_verifikasi' => 'belum_verifikasi',
    ]);
});

test('mitra tidak bisa membuat dapur dengan kabupaten_kota di luar Banten', function () {
    $mitra = makeMitra();

    $this->actingAs($mitra)
        ->post(route('mitra.dapurs.store'), [
            'nama' => 'Dapur Luar',
            'kecamatan' => 'Kecamatan X',
            'kabupaten_kota' => 'Kabupaten Bogor',
        ])
        ->assertSessionHasErrors('kabupaten_kota');
});

test('mitra bisa melihat detail dapur miliknya', function () {
    $mitra = makeMitra();
    $dapur = Dapur::factory()->create(['mitra_id' => $mitra->id, 'nama' => 'Dapur Saya']);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.show', $dapur))
        ->assertOk()
        ->assertSee('Dapur Saya');
});

test('mitra tidak bisa melihat detail dapur milik mitra lain', function () {
    $mitra = makeMitra();
    $dapurLain = Dapur::factory()->create(['mitra_id' => User::factory()->create(['role' => 'mitra'])->id]);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.show', $dapurLain))
        ->assertForbidden();
});

test('mitra bisa mengedit dapur miliknya', function () {
    $mitra = makeMitra();
    $dapur = Dapur::factory()->create(['mitra_id' => $mitra->id, 'nama' => 'Dapur Lama']);

    $this->actingAs($mitra)
        ->put(route('mitra.dapurs.update', $dapur), [
            'nama' => 'Dapur Baru',
            'alamat' => 'Jl. Raya Baru',
            'map_embed_url' => null,
            'kecamatan' => 'Kecamatan B',
            'kabupaten_kota' => 'Kabupaten Serang',
        ])
        ->assertRedirect(route('mitra.dapurs.index'))
        ->assertSessionHas('status');

    $this->assertDatabaseHas('dapurs', [
        'id' => $dapur->id,
        'nama' => 'Dapur Baru',
    ]);
});

test('mitra tidak bisa mengedit dapur milik mitra lain', function () {
    $mitra = makeMitra();
    $dapurLain = Dapur::factory()->create(['mitra_id' => User::factory()->create(['role' => 'mitra'])->id]);

    $this->actingAs($mitra)
        ->put(route('mitra.dapurs.update', $dapurLain), [
            'nama' => 'Dapur Diubah',
            'alamat' => 'Jl. Baru',
            'map_embed_url' => null,
            'kecamatan' => 'Kecamatan A',
            'kabupaten_kota' => 'Kota Serang',
        ])
        ->assertForbidden();
});

test('mitra tidak bisa mengubah status_verifikasi', function () {
    $mitra = makeMitra();
    $dapur = Dapur::factory()->create(['mitra_id' => $mitra->id, 'status_verifikasi' => 'belum_verifikasi']);

    $this->actingAs($mitra)
        ->put(route('mitra.dapurs.update', $dapur), [
            'nama' => $dapur->nama,
            'alamat' => $dapur->alamat,
            'map_embed_url' => $dapur->map_embed_url,
            'kecamatan' => $dapur->kecamatan,
            'kabupaten_kota' => $dapur->kabupaten_kota,
            'status_verifikasi' => 'terverifikasi',
        ])
        ->assertRedirect(route('mitra.dapurs.index'));

    $this->assertDatabaseHas('dapurs', [
        'id' => $dapur->id,
        'status_verifikasi' => 'belum_verifikasi',
    ]);
});

test('non-divisi mitra tidak bisa akses halaman mitra dapur', function () {
    $user = User::factory()->create(['role' => 'pimpinan']);

    $this->actingAs($user)
        ->get(route('mitra.dapurs.index'))
        ->assertForbidden();
});
