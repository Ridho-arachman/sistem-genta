<?php

use App\Models\Berita;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->humas = User::factory()->create(['role' => 'humas']);
    $this->organisasi = User::factory()->create(['role' => 'organisasi']);

    // Matriks 4D: humas dapat hak admin_unit di module humas pada room aktifnya.
    UserRoomRole::query()->create([
        'user_id' => $this->humas->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'humas',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
});

// ==================== INDEX ====================

test('humas can view berita index', function () {
    Berita::factory()->count(3)->create();

    $this->actingAs($this->humas)
        ->get(route('humas.berita.index'))
        ->assertOk();
});

test('admin can view berita index', function () {
    Berita::factory()->count(3)->create();

    $this->actingAs($this->admin)
        ->get(route('humas.berita.index'))
        ->assertOk();
});

test('organisasi cannot access berita index (403)', function () {
    $this->actingAs($this->organisasi)
        ->get(route('humas.berita.index'))
        ->assertStatus(403);
});

// ==================== CREATE ====================

test('humas can view berita create form', function () {
    $this->actingAs($this->humas)
        ->get(route('humas.berita.create'))
        ->assertOk()
        ->assertSee('Buat Berita');
});

test('admin cannot view berita create form (no module.berita permission)', function () {
    $this->actingAs($this->admin)
        ->get(route('humas.berita.create'))
        ->assertStatus(403);
});

test('humas can create berita', function () {
    $this->actingAs($this->humas)
        ->post(route('humas.berita.store'), [
            'judul' => 'Berita Contoh',
            'slug' => 'berita-contoh',
            'ringkasan' => 'Ini adalah ringkasan berita contoh.',
            'isi' => 'Ini adalah isi lengkap berita contoh.',
            'status' => 'draft',
        ])
        ->assertRedirect(route('humas.berita.index'))
        ->assertSessionHas('status', 'Berita berhasil dibuat.');

    $this->assertDatabaseHas('beritas', [
        'judul' => 'Berita Contoh',
        'slug' => 'berita-contoh',
        'status' => 'draft',
        'author_id' => $this->humas->id,
    ]);
});

// ==================== SHOW ====================

test('humas can view berita show', function () {
    $berita = Berita::factory()->published()->create(['author_id' => $this->humas->id]);

    $this->actingAs($this->humas)
        ->get(route('humas.berita.show', $berita))
        ->assertOk()
        ->assertSee($berita->judul);
});

test('admin can view published berita show', function () {
    $berita = Berita::factory()->published()->create();

    $this->actingAs($this->admin)
        ->get(route('humas.berita.show', $berita))
        ->assertOk();
});

// ==================== UPDATE ====================

test('humas can update own berita', function () {
    $berita = Berita::factory()->draft()->create(['author_id' => $this->humas->id]);

    $this->actingAs($this->humas)
        ->put(route('humas.berita.update', $berita), [
            'judul' => 'Judul Diperbarui',
            'slug' => $berita->slug,
            'status' => 'published',
        ])
        ->assertRedirect(route('humas.berita.index'))
        ->assertSessionHas('status', 'Berita berhasil diperbarui.');

    $this->assertDatabaseHas('beritas', [
        'id' => $berita->id,
        'judul' => 'Judul Diperbarui',
        'status' => 'published',
    ]);
});

// ==================== DESTROY ====================

test('humas can delete own berita', function () {
    $berita = Berita::factory()->draft()->create(['author_id' => $this->humas->id]);

    $this->actingAs($this->humas)
        ->delete(route('humas.berita.destroy', $berita))
        ->assertRedirect(route('humas.berita.index'))
        ->assertSessionHas('status', 'Berita berhasil dihapus.');

    $this->assertSoftDeleted('beritas', ['id' => $berita->id]);
});
