<?php

use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->pengawas = User::factory()->pengawas()->create();
});

test('admin bisa membuat pengawas dengan dapur di satu kabupaten/kota', function () {
    $dapurs = Dapur::factory()->count(3)->create(['kabupaten_kota' => 'Kota Serang']);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Pengawas Serang',
            'email' => 'pengawas.serang@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pengawas',
            'kabupaten_kota' => 'Kota Serang',
            'dapur_ids' => $dapurs->pluck('id')->all(),
        ])
        ->assertRedirect(route('admin.users'))
        ->assertSessionHas('status');

    $user = User::query()->where('email', 'pengawas.serang@test.com')->with('dapurs')->firstOrFail();
    expect($user->kabupaten_kota)->toBe('Kota Serang')
        ->and($user->dapurs->count())->toBe(3)
        ->and($user->dapurs->pluck('kabupaten_kota')->unique()->values()->all())->toBe(['Kota Serang']);
});

test('admin tidak bisa membuat pengawas dengan dapur lintas kabupaten/kota', function () {
    $dapurSerang = Dapur::factory()->create(['kabupaten_kota' => 'Kota Serang']);
    $dapurLain = Dapur::factory()->create(['kabupaten_kota' => 'Kota Cilegon']);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Pengawas Lintasan',
            'email' => 'pengawas.lintasan@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pengawas',
            'kabupaten_kota' => 'Kota Serang',
            'dapur_ids' => [$dapurSerang->id, $dapurLain->id],
        ])
        ->assertSessionHasErrors();

    expect(User::where('email', 'pengawas.lintasan@test.com')->exists())->toBeFalse();
});

test('admin tidak bisa membuat pengawas lebih dari 5 dapur', function () {
    $dapurs = Dapur::factory()->count(6)->create(['kabupaten_kota' => 'Kota Serang']);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.users.store'), [
            'name' => 'Pengawas Terlalu Banyak',
            'email' => 'pengawas.banyak@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'pengawas',
            'kabupaten_kota' => 'Kota Serang',
            'dapur_ids' => $dapurs->pluck('id')->all(),
        ])
        ->assertSessionHasErrors();

    expect(User::where('email', 'pengawas.banyak@test.com')->exists())->toBeFalse();
});

test('admin bisa pindah kabupaten/kota pengawas dan pivot dapur lama di-reset', function () {
    $dapursSerang = Dapur::factory()->count(3)->create(['kabupaten_kota' => 'Kota Serang']);
    $dapursCilegon = Dapur::factory()->count(2)->create(['kabupaten_kota' => 'Kota Cilegon']);

    $pengawas = User::factory()->pengawas()->create([
        'kabupaten_kota' => 'Kota Serang',
    ]);
    $pengawas->dapurs()->sync($dapursSerang->pluck('id')->map(fn ($id) => (string) $id)->all());

    $response = $this->actingAs($this->admin)
        ->put(route('admin.users.update', $pengawas), [
            'name' => $pengawas->name,
            'email' => $pengawas->email,
            'role' => 'pengawas',
            'kabupaten_kota' => 'Kota Cilegon',
            'dapur_ids' => $dapursCilegon->pluck('id')->map(fn ($id) => (string) $id)->all(),
        ])
        ->assertRedirect(route('admin.users'))
        ->assertSessionHas('status');

    expect($pengawas->fresh()->kabupaten_kota)->toBe('Kota Cilegon')
        ->and($pengawas->fresh()->dapurs->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all())->toBe($dapursCilegon->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all())
        ->and($pengawas->fresh()->dapurs->pluck('kabupaten_kota')->unique()->values()->all())->toBe(['Kota Cilegon']);
});

test('pengawas tidak bisa mengakses dapur di luar kabupaten/kotanya meski pernah di-pivot', function () {
    $dapurLuar = Dapur::factory()->create(['kabupaten_kota' => 'Kota Cilegon']);
    $this->pengawas->kabupaten_kota = 'Kota Serang';
    $this->pengawas->save();
    $this->pengawas->dapurs()->attach($dapurLuar->id);

    expect($this->pengawas->fresh()->canAccessDapur($dapurLuar->id))->toBeFalse();
});

test('pengawas tidak bisa buat laporan ke dapur di luar kabupaten/kotanya', function () {
    $dapurLuar = Dapur::factory()->create(['kabupaten_kota' => 'Kota Cilegon']);
    $this->pengawas->kabupaten_kota = 'Kota Serang';
    $this->pengawas->save();
    $this->pengawas->dapurs()->attach($dapurLuar->id);

    // Pintu tulis laporan (LaporanController@store) kini lewat LaporanPolicy::create
    // (isu #103): grant editor supaya request sampai ke validasi dapur.
    UserRoomRole::query()->create([
        'user_id' => $this->pengawas->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => true,
    ]);

    $this->actingAs($this->pengawas)
        ->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapurLuar->id,
            'selfie_photo' => 'data:image/jpeg;base64,/9j/4AAQSkZJRgABAQAAAQABAAD//g',
            'latitude' => -6.1352,
            'longitude' => 106.1568,
            'address' => 'Jl. Raya Kasemen',
            'hasil' => ['sesuai_standar', 'sesuai_standar', 'sesuai_standar', 'sesuai_standar', 'sesuai_standar'],
        ])
        ->assertSessionHasErrors('dapur_id');

    expect(Laporan::query()->where('dapur_id', $dapurLuar->id)->exists())->toBeFalse();
});
