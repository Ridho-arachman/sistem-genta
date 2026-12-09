<?php

use App\Models\Dapur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('mitra bisa lihat halaman index dapur miliknya', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);
    Dapur::factory()->count(3)->create(['mitra_id' => $mitra->id]);
    Dapur::factory()->create(['mitra_id' => null]);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.index'))
        ->assertOk()
        ->assertSee('Daftar Dapur');
});

test('mitra tidak bisa akses dapur bukan miliknya', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);
    $dapurLain = Dapur::factory()->create(['mitra_id' => User::factory()->create(['role' => 'mitra'])->id]);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.show', $dapurLain))
        ->assertForbidden();
});

test('mitra bisa membuat dapur baru', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);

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
    $mitra = User::factory()->create(['role' => 'mitra']);

    $this->actingAs($mitra)
        ->post(route('mitra.dapurs.store'), [
            'nama' => 'Dapur Luar',
            'kecamatan' => 'Kecamatan X',
            'kabupaten_kota' => 'Kabupaten Bogor',
        ])
        ->assertSessionHasErrors('kabupaten_kota');
});

test('mitra bisa melihat detail dapur miliknya', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);
    $dapur = Dapur::factory()->create(['mitra_id' => $mitra->id, 'nama' => 'Dapur Saya']);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.show', $dapur))
        ->assertOk()
        ->assertSee('Dapur Saya');
});

test('mitra tidak bisa melihat detail dapur milik mitra lain', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);
    $dapurLain = Dapur::factory()->create(['mitra_id' => User::factory()->create(['role' => 'mitra'])->id]);

    $this->actingAs($mitra)
        ->get(route('mitra.dapurs.show', $dapurLain))
        ->assertForbidden();
});

test('mitra bisa mengedit dapur miliknya', function () {
    $mitra = User::factory()->create(['role' => 'mitra']);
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
    $mitra = User::factory()->create(['role' => 'mitra']);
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
    $mitra = User::factory()->create(['role' => 'mitra']);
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
