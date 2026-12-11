<?php

use App\Models\Berita;
use App\Models\Dapur;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->humas = User::factory()->create(['role' => 'humas']);
    // Matriks 4D: humas dapat hak admin_unit di module humas pada room aktifnya.
    UserRoomRole::query()->create([
        'user_id' => $this->humas->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
    $this->sdm = User::factory()->create(['role' => 'sdm']);
    $this->organisasi = User::factory()->create(['role' => 'organisasi']);
    $this->mitraA = User::factory()->create(['role' => 'mitra']);
    $this->mitraB = User::factory()->create(['role' => 'mitra']);
    $this->pimpinan = User::factory()->create(['role' => 'pimpinan']);
});

// ==================== MITRA → DAPUR LAIN (scopeForUser fail-closed) ====================

test('mitra A tidak bisa lihat dapur mitra B via scopeForUser', function () {
    $dapurA = Dapur::factory()->create(['mitra_id' => $this->mitraA->id, 'nama' => 'Dapur Mitra A']);
    $dapurB = Dapur::factory()->create(['mitra_id' => $this->mitraB->id, 'nama' => 'Dapur Mitra B']);

    $dapursA = (new Dapur)->scopeForUser(Dapur::query(), $this->mitraA)->get();

    expect($dapursA->contains('id', $dapurA->id))->toBeTrue();
    expect($dapursA->contains('id', $dapurB->id))->toBeFalse();
});

test('mitra B tidak bisa lihat dapur mitra A via scopeForUser', function () {
    $dapurA = Dapur::factory()->create(['mitra_id' => $this->mitraA->id]);
    $dapurB = Dapur::factory()->create(['mitra_id' => $this->mitraB->id]);

    $dapursB = (new Dapur)->scopeForUser(Dapur::query(), $this->mitraB)->get();

    expect($dapursB->contains('id', $dapurA->id))->toBeFalse();
    expect($dapursB->contains('id', $dapurB->id))->toBeTrue();
});

test('mitra tanpa dapurs mendapat 0 baris via scopeForUser', function () {
    Dapur::factory()->count(3)->create(['mitra_id' => $this->mitraA->id]);

    $dapurs = (new Dapur)->scopeForUser(Dapur::query(), $this->mitraB)->get();

    expect($dapurs->isEmpty())->toBeTrue();
});

// ==================== DIVISI → MODUL DIVISI LAIN ====================

test('humas tidak bisa akses route organisasi (modul organisasi)', function () {
    $this->actingAs($this->humas)
        ->get(route('organisasi.unit.index'))
        ->assertStatus(403);
});

test('sdm tidak bisa akses route berita (modul humas)', function () {
    $this->actingAs($this->sdm)
        ->get(route('humas.berita.index'))
        ->assertStatus(403);
});

test('organisasi tidak bisa akses route berita (modul humas)', function () {
    $this->actingAs($this->organisasi)
        ->get(route('humas.berita.index'))
        ->assertStatus(403);
});

test('pimpinan tidak bisa akses route berita (tanpa izin module.berita)', function () {
    $this->actingAs($this->pimpinan)
        ->get(route('humas.berita.index'))
        ->assertStatus(403);
});

// ==================== USER TANPA IZIN → 403 ====================

test('user tidak login tidak bisa akses route berita', function () {
    $this->get(route('humas.berita.index'))
        ->assertRedirect(route('login'));
});

// ==================== API PUBLIK HANYA DATA PUBLISHED ====================

test('non-humas user tidak bisa lihat berita draft', function () {
    $draft = Berita::factory()->draft()->create(['author_id' => $this->humas->id]);

    $this->actingAs($this->admin)
        ->get(route('humas.berita.show', $draft))
        ->assertStatus(403);
});

test('non-humas user bisa lihat berita published', function () {
    $published = Berita::factory()->published()->create(['author_id' => $this->humas->id]);

    $this->actingAs($this->admin)
        ->get(route('humas.berita.show', $published))
        ->assertOk()
        ->assertSee($published->judul);
});

test('humas user bisa lihat berita draft sendiri', function () {
    $draft = Berita::factory()->draft()->create(['author_id' => $this->humas->id]);

    $this->actingAs($this->humas)
        ->get(route('humas.berita.show', $draft))
        ->assertOk()
        ->assertSee($draft->judul);
});
