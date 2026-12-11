<?php

use App\Models\ProgramPembinaan;
use App\Models\Room;
use App\Models\UnitOrganisasi;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Room default: factory data organisasi dibuat di room ini.
    $this->roomId = Room::ensureDefaultId();

    // Otorisasi lewat UnitOrganisasiPolicy/ProgramPembinaanPolicy (matriks 4D
    // room-scoped, fail-closed) — bukan kolom users.role.
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->organisasi = User::factory()->create(['role' => 'organisasi']);
    $this->pimpinan = User::factory()->create(['role' => 'pimpinan']);
    $this->humas = User::factory()->create(['role' => 'humas']);

    foreach ([[$this->organisasi, 'admin_unit'], [$this->pimpinan, 'viewer']] as [$user, $role]) {
        UserRoomRole::query()->create([
            'user_id' => $user->id,
            'room_id' => $this->roomId,
            'module_id' => 'organisasi',
            'role' => $role,
            'is_active' => true,
        ]);
        $user->setActiveRoom($this->roomId);
    }
});

// ==================== UNIT ORGANISASI ====================

test('organisasi can view unit index', function () {
    UnitOrganisasi::factory()->count(3)->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.unit.index'))
        ->assertOk()
        ->assertSee('Struktur Organisasi');
});

test('admin can view unit index', function () {
    UnitOrganisasi::factory()->count(3)->create();

    $this->actingAs($this->admin)
        ->get(route('organisasi.unit.index'))
        ->assertOk();
});

test('pimpinan can view unit index (read-only)', function () {
    UnitOrganisasi::factory()->count(3)->create();

    $this->actingAs($this->pimpinan)
        ->get(route('organisasi.unit.index'))
        ->assertOk();
});

test('humas cannot access unit index (403)', function () {
    $this->actingAs($this->humas)
        ->get(route('organisasi.unit.index'))
        ->assertStatus(403);
});

test('organisasi can view unit create form', function () {
    $this->actingAs($this->organisasi)
        ->get(route('organisasi.unit.create'))
        ->assertOk()
        ->assertSee('Tambah Unit Organisasi');
});

test('pimpinan cannot view unit create form (read-only)', function () {
    $this->actingAs($this->pimpinan)
        ->get(route('organisasi.unit.create'))
        ->assertStatus(403);
});

test('organisasi can create unit', function () {
    $this->actingAs($this->organisasi)
        ->post(route('organisasi.unit.store'), [
            'nama' => 'Divisi Humas',
            'tipe' => 'pembina',
            'parent_id' => null,
            'urutan' => 1,
            'keterangan' => 'Unit pembina humas',
        ])
        ->assertRedirect(route('organisasi.unit.index'))
        ->assertSessionHas('status', 'Unit organisasi berhasil ditambahkan.');

    $this->assertDatabaseHas('unit_organisasi', [
        'nama' => 'Divisi Humas',
        'tipe' => 'pembina',
    ]);
});

test('organisasi can create unit with parent (hirarki)', function () {
    $parent = UnitOrganisasi::factory()->create(['nama' => 'Unit Induk', 'tipe' => 'pembina']);

    $this->actingAs($this->organisasi)
        ->post(route('organisasi.unit.store'), [
            'nama' => 'Unit Anak',
            'tipe' => 'pelaksana',
            'parent_id' => (string) $parent->id,
            'urutan' => 1,
        ])
        ->assertRedirect(route('organisasi.unit.index'));

    $this->assertDatabaseHas('unit_organisasi', [
        'nama' => 'Unit Anak',
        'parent_id' => (string) $parent->id,
    ]);
});

test('organisasi cannot create unit with cycle (parent is descendant)', function () {
    $parent = UnitOrganisasi::factory()->create(['nama' => 'Induk', 'tipe' => 'pembina']);
    $child = UnitOrganisasi::factory()->create(['nama' => 'Anak', 'tipe' => 'pelaksana', 'parent_id' => (string) $parent->id]);

    // Coba set parent dari child menjadi parent itu sendiri (siklus)
    $this->actingAs($this->organisasi)
        ->put(route('organisasi.unit.update', $child), [
            'nama' => 'Anak',
            'tipe' => 'pelaksana',
            'parent_id' => (string) $parent->id,
            'urutan' => 1,
        ])
        ->assertSessionHasErrors('parent_id');
});

test('organisasi can view unit show', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.unit.show', $unit))
        ->assertOk()
        ->assertSee($unit->nama);
});

test('organisasi can view unit edit form', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.unit.edit', $unit))
        ->assertOk()
        ->assertSee('Ubah Unit Organisasi');
});

test('pimpinan cannot view unit edit form (read-only)', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->pimpinan)
        ->get(route('organisasi.unit.edit', $unit))
        ->assertStatus(403);
});

test('organisasi can update unit', function () {
    $unit = UnitOrganisasi::factory()->create(['nama' => 'Nama Lama']);

    $this->actingAs($this->organisasi)
        ->put(route('organisasi.unit.update', $unit), [
            'nama' => 'Nama Baru',
            'tipe' => 'pelaksana',
            'parent_id' => null,
            'urutan' => 5,
        ])
        ->assertRedirect(route('organisasi.unit.show', $unit))
        ->assertSessionHas('status', 'Unit organisasi berhasil diperbarui.');

    $this->assertDatabaseHas('unit_organisasi', [
        'id' => $unit->id,
        'nama' => 'Nama Baru',
    ]);
});

test('organisasi cannot delete unit with children', function () {
    $parent = UnitOrganisasi::factory()->create(['nama' => 'Induk']);
    UnitOrganisasi::factory()->create(['nama' => 'Anak', 'parent_id' => (string) $parent->id]);

    $this->actingAs($this->organisasi)
        ->delete(route('organisasi.unit.destroy', $parent))
        ->assertSessionHasErrors('unit');

    $this->assertDatabaseHas('unit_organisasi', ['id' => (string) $parent->id]);
});

test('organisasi cannot delete unit with programs', function () {
    $unit = UnitOrganisasi::factory()->create();
    ProgramPembinaan::factory()->create(['unit_id' => $unit->id]);

    $this->actingAs($this->organisasi)
        ->delete(route('organisasi.unit.destroy', $unit))
        ->assertSessionHasErrors('unit');

    $this->assertDatabaseHas('unit_organisasi', ['id' => $unit->id]);
});

test('organisasi can delete unit without children or programs', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->organisasi)
        ->delete(route('organisasi.unit.destroy', $unit))
        ->assertRedirect(route('organisasi.unit.index'))
        ->assertSessionHas('status', 'Unit organisasi berhasil dihapus.');

    $this->assertSoftDeleted('unit_organisasi', ['id' => $unit->id]);
});

// ==================== PROGRAM PEMBINAAN ====================

test('organisasi can view program index', function () {
    ProgramPembinaan::factory()->count(3)->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.program.index'))
        ->assertOk()
        ->assertSee('Program Pembinaan');
});

test('organisasi can filter program by status', function () {
    ProgramPembinaan::factory()->count(2)->create(['status' => 'draft']);
    ProgramPembinaan::factory()->count(1)->create(['status' => 'berjalan']);

    $response = $this->actingAs($this->organisasi)
        ->get(route('organisasi.program.index', ['status' => 'draft']))
        ->assertOk();

    $response->assertSee('Draft');
});

test('organisasi can view program create form', function () {
    UnitOrganisasi::factory()->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.program.create'))
        ->assertOk()
        ->assertSee('Tambah Program Pembinaan');
});

test('organisasi can create program', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->organisasi)
        ->post(route('organisasi.program.store'), [
            'nama' => 'Program PKK Tahunan',
            'unit_id' => (string) $unit->id,
            'pembina' => 'Bapak A',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2026-12-31',
            'deskripsi' => 'Program pembinaan PKK tahun 2026',
            'status' => 'draft',
            'target_sasaran' => 100,
        ])
        ->assertRedirect(route('organisasi.program.index'))
        ->assertSessionHas('status', 'Program pembinaan berhasil ditambahkan.');

    $this->assertDatabaseHas('program_pembinaan', [
        'nama' => 'Program PKK Tahunan',
        'unit_id' => (string) $unit->id,
    ]);
});

test('organisasi cannot create program with periode_selesai before periode_mulai', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->organisasi)
        ->post(route('organisasi.program.store'), [
            'nama' => 'Program Test',
            'unit_id' => (string) $unit->id,
            'pembina' => 'Bapak A',
            'periode_mulai' => '2026-12-31',
            'periode_selesai' => '2026-01-01',
            'status' => 'draft',
        ])
        ->assertSessionHasErrors('periode_selesai');
});

test('organisasi can view program show', function () {
    $program = ProgramPembinaan::factory()->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.program.show', $program))
        ->assertOk()
        ->assertSee($program->nama);
});

test('organisasi can view program edit form', function () {
    $program = ProgramPembinaan::factory()->create();

    $this->actingAs($this->organisasi)
        ->get(route('organisasi.program.edit', $program))
        ->assertOk()
        ->assertSee('Ubah Program Pembinaan');
});

test('pimpinan cannot view program edit form (read-only)', function () {
    $program = ProgramPembinaan::factory()->create();

    $this->actingAs($this->pimpinan)
        ->get(route('organisasi.program.edit', $program))
        ->assertStatus(403);
});

test('organisasi can update program', function () {
    $program = ProgramPembinaan::factory()->create(['nama' => 'Nama Lama']);

    $this->actingAs($this->organisasi)
        ->put(route('organisasi.program.update', $program), [
            'nama' => 'Nama Baru',
            'unit_id' => (string) $program->unit_id,
            'pembina' => 'Ibu B',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2026-12-31',
            'status' => 'berjalan',
        ])
        ->assertRedirect(route('organisasi.program.show', $program))
        ->assertSessionHas('status', 'Program pembinaan berhasil diperbarui.');

    $this->assertDatabaseHas('program_pembinaan', [
        'id' => $program->id,
        'nama' => 'Nama Baru',
    ]);
});

test('organisasi can delete program', function () {
    $program = ProgramPembinaan::factory()->create();

    $this->actingAs($this->organisasi)
        ->delete(route('organisasi.program.destroy', $program))
        ->assertRedirect(route('organisasi.program.index'))
        ->assertSessionHas('status', 'Program pembinaan berhasil dihapus.');

    $this->assertSoftDeleted('program_pembinaan', ['id' => $program->id]);
});

// ==================== VIEWER ORGANISASI → PINTU TULIS 403 ====================
// Issue #87 blocker B1: viewer (mis. pimpinan) hanya path read-only via view.

test('viewer organisasi cannot update unit via route (403)', function () {
    $unit = UnitOrganisasi::factory()->create(['nama' => 'Nama Lama']);

    $this->actingAs($this->pimpinan)
        ->put(route('organisasi.unit.update', $unit), [
            'nama' => 'Nama Baru',
            'tipe' => 'pelaksana',
            'parent_id' => null,
            'urutan' => 5,
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('unit_organisasi', ['id' => $unit->id, 'nama' => 'Nama Lama']);
});

test('viewer organisasi cannot delete unit via route (403)', function () {
    $unit = UnitOrganisasi::factory()->create();

    $this->actingAs($this->pimpinan)
        ->delete(route('organisasi.unit.destroy', $unit))
        ->assertForbidden();

    $this->assertDatabaseHas('unit_organisasi', ['id' => $unit->id, 'deleted_at' => null]);
});

test('viewer organisasi cannot update or delete program via route (403)', function () {
    $program = ProgramPembinaan::factory()->create(['nama' => 'Nama Lama']);

    $this->actingAs($this->pimpinan)
        ->put(route('organisasi.program.update', $program), [
            'nama' => 'Nama Baru',
            'unit_id' => (string) $program->unit_id,
            'pembina' => 'Ibu B',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2026-12-31',
            'status' => 'berjalan',
        ])
        ->assertForbidden();

    $this->actingAs($this->pimpinan)
        ->delete(route('organisasi.program.destroy', $program))
        ->assertForbidden();

    $this->assertDatabaseHas('program_pembinaan', ['id' => $program->id, 'nama' => 'Nama Lama']);
});
