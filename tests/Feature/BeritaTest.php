<?php

use App\Models\Berita;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('public');
});

test('humas dengan izin module.berita bisa akses halaman index berita', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    $user = $user->fresh();
    Berita::factory()->count(3)->create(['author_id' => $user->id, 'status' => 'published']);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.humas.berita.index'))
        ->assertOk();
});

test('user tanpa izin module.berita mendapat 403 pada index berita', function (string $role, int $expectedStatus) {
    $user = User::factory()->create(['role' => $role]);
    $this->seed(PermissionSeeder::class);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.humas.berita.index'))
        ->assertStatus($expectedStatus);
})->with([
    'pengawas' => ['pengawas', 302],
    'kepala_dapur' => ['kepala_dapur', 302],
    'pimpinan' => ['pimpinan', 403],
    'sdm' => ['sdm', 403],
    'organisasi' => ['organisasi', 403],
    'mitra' => ['mitra', 403],
]);

test('admin bisa akses semua halaman berita', function () {
    $admin = User::factory()->admin()->create();
    $this->seed(PermissionSeeder::class);

    $this->actingAs($admin)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->get(route('ruang.humas.berita.index'))
        ->assertOk();
});

test('humas bisa membuat berita baru', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    $user = $user->fresh();

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->post(route('ruang.humas.berita.store'), [
            'judul' => 'Berita Contoh',
            'ringkasan' => 'Ini ringkasan contoh.',
            'isi' => '<p>Ini isi berita.</p>',
            'status' => 'draft',
        ])
        ->assertRedirect(route('ruang.humas.berita.show', Berita::first()))
        ->assertSessionHas('status');

    expect(Berita::first()->judul)->toBe('Berita Contoh')
        ->and(Berita::first()->status)->toBe('draft')
        ->and(Berita::first()->author_id)->toBe($user->id)
        ->and(Berita::first()->slug)->toBe('berita-contoh');
});

test('slug unik otomatis dengan sufiks duplikasi', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    $user = $user->fresh();

    Berita::factory()->create(['author_id' => $user->id, 'judul' => 'Berita Sama', 'slug' => 'berita-sama']);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->post(route('ruang.humas.berita.store'), [
            'judul' => 'Berita Sama',
            'status' => 'draft',
        ])
        ->assertRedirect(route('ruang.humas.berita.show', Berita::where('slug', 'berita-sama-2')->first()));

    $latest = Berita::where('slug', 'berita-sama-2')->first();
    expect($latest->slug)->not->toBe('berita-sama')
        ->and($latest->slug)->toMatch('/^berita-sama-\d+$/');
});

test('humas bisa mengedit dan memperbarui berita miliknya', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    $user = $user->fresh();
    $berita = Berita::factory()->create(['author_id' => $user->id, 'status' => 'draft']);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->put(route('ruang.humas.berita.update', $berita), [
            'judul' => 'Judul Diperbarui',
            'slug' => $berita->slug,
            'status' => 'published',
        ])
        ->assertRedirect(route('ruang.humas.berita.show', $berita));

    expect($berita->fresh()->judul)->toBe('Judul Diperbarui')
        ->and($berita->fresh()->status)->toBe('published')
        ->and($berita->fresh()->published_at)->not->toBeNull();
});

test('humas bisa soft delete berita miliknya', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    $user = $user->fresh();
    $berita = Berita::factory()->create(['author_id' => $user->id]);

    $this->actingAs($user)
        ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
        ->delete(route('ruang.humas.berita.destroy', $berita))
        ->assertRedirect(route('ruang.humas.berita.index'));

    expect(Berita::where('id', $berita->id)->exists())->toBeFalse()
        ->and(Berita::withTrashed()->where('id', $berita->id)->exists())->toBeTrue();
});

test('feed publik hanya menampilkan berita published, tidak bocor draft', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    Berita::factory()->published()->count(2)->create(['author_id' => $user->id]);
    Berita::factory()->count(3)->create(['author_id' => $user->id, 'status' => 'draft']);

    $this->get(route('api.berita.index'))
        ->assertOk();

    expect($this->get(route('api.berita.index'))->viewData('beritas')->count())->toBe(2);
});

test('detail publik oleh slug tidak bisa mengakses draft', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    $draft = Berita::factory()->create(['author_id' => $user->id, 'status' => 'draft', 'slug' => 'berita-draft']);
    $published = Berita::factory()->published()->create(['author_id' => $user->id, 'slug' => 'berita-published']);

    $this->get(route('api.berita.show', $draft->slug))
        ->assertNotFound();

    $this->get(route('api.berita.show', $published->slug))
        ->assertOk()
        ->assertSee($published->judul);
});

test('pagination pada feed publik', function () {
    $user = User::factory()->create(['role' => 'humas']);
    $this->seed(PermissionSeeder::class);
    Berita::factory()->published()->count(15)->create(['author_id' => $user->id]);

    $response = $this->get(route('api.berita.index'));
    $response->assertOk();
    expect($response->viewData('beritas')->count())->toBe(10);
});
