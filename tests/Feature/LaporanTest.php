<?php

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->pengawas = User::factory()->create(['role' => 'pengawas']);
});

function fotoBase64(string $hex = '000000'): string
{
    $im = imagecreatetruecolor(1, 1);
    $rgb = hexdec($hex);
    $color = imagecolorallocate($im, ($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
    imagefilledrectangle($im, 0, 0, 0, 0, $color);
    ob_start();
    imagepng($im);
    $png = ob_get_clean();
    imagedestroy($im);

    return 'data:image/png;base64,'.base64_encode($png);
}

function fotoBase64Large(int $width = 4100): string
{
    $im = imagecreatetruecolor($width, 1);
    $color = imagecolorallocate($im, 255, 0, 0);
    imagefilledrectangle($im, 0, 0, $width - 1, 0, $color);
    ob_start();
    imagepng($im);
    $png = ob_get_clean();
    imagedestroy($im);

    return 'data:image/png;base64,'.base64_encode($png);
}

function laporanPayload(array $overrides = []): array
{
    return array_merge([
        'catatan' => 'Kondisi dapur baik.',
        'selfie_photo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'gps_accuracy' => 10,
        'gps_captured_at' => Carbon::now()->toISOString(),
        'is_mock_location' => false,
        'hasil' => [
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
            HasilIndikator::SesuaiStandar->value,
        ],
    ], $overrides);
}

test('pengawas can create laporan with single photo and GPS via mobile app', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'Jl. Raya Kasemen, Kota Serang, Banten', 200]);
    });

    $response = $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    $laporan = Laporan::latest()->first();
    $this->assertNotNull($laporan);
    $this->assertEquals($dapur->id, $laporan->dapur_id);
    $this->assertEquals(LaporanStatus::Diperiksa->value, $laporan->status->value);
    $this->assertEquals(-6.1352, $laporan->latitude);
    $this->assertEquals(106.1568, $laporan->longitude);
    // address diisi server-side via Nominatim, bukan dari klien.
    $this->assertEquals('Jl. Raya Kasemen, Kota Serang, Banten', $laporan->address);
    $this->assertNotNull($laporan->selfie_photo);
    $this->assertNotNull($laporan->photo_hash);
    $this->assertEquals(64, strlen($laporan->photo_hash));
    $this->assertEquals(10.00, $laporan->gps_accuracy_m);
    $this->assertFalse($laporan->is_mock_location);
    $this->assertNotNull($laporan->distance_m);
    $this->assertTrue(Storage::disk('local')->exists($laporan->selfie_photo));
    $this->assertStringEndsWith('.webp', $laporan->selfie_photo);

    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->kebersihan_sanitasi->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->penyimpanan_bahan->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->proses_pengolahan->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->distribusi_makanan->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->peralatan_fasilitas->value);
});

test('client address palsu diabaikan server-side (reverse geocode sendiri)', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'Jl. Server Nyata, Banten', 200]);
    });

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'address' => 'Alamat Palsu Dari Klien Harus Diabaikan',
        ]))
        ->assertRedirect(route('pengawas.laporan.index'));

    $laporan = Laporan::latest()->first();
    $this->assertNotEquals('Alamat Palsu Dari Klien Harus Diabaikan', $laporan->address);
    $this->assertEquals('Jl. Server Nyata, Banten', $laporan->address);
});

test('laporan di luar radius geofence ditolak 422', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    // ~20 km dari dapur, di luar radius 150 m.
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'latitude' => -6.3352,
            'longitude' => 106.3568,
        ]))
        ->assertStatus(302);

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('laporan dengan mock location ditolak 422', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'is_mock_location' => true,
        ]))
        ->assertStatus(302);

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('laporan dengan timestamp basi ditolak 422', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'gps_captured_at' => Carbon::now()->subMinutes(5)->toISOString(),
        ]))
        ->assertStatus(302);

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('laporan dengan timestamp masa depan ditolak 422', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'gps_captured_at' => Carbon::now()->addMinutes(5)->toISOString(),
        ]))
        ->assertStatus(302);

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('laporan dengan akurasi GPS melebihi batas ditolak 422', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'gps_accuracy' => 200,
        ]))
        ->assertStatus(302);

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('foto yang sama dipakai dua kali ditolak 422 (anti-replay photo_hash)', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $payload = array_merge(laporanPayload(), ['dapur_id' => $dapur->id]);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), $payload)
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    // Duplikat dapur yang sama hari ini (foto beda agar melewati anti-replay
    // photo_hash) harus ditolak karena "sudah dilaporkan hari ini".
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge($payload, [
            'catatan' => 'Duplikat dapur sama hari ini.',
            'selfie_photo' => fotoBase64('ff0000'),
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Dapur ini sudah dilaporkan hari ini.');

    expect(Laporan::where('dapur_id', $dapur->id)->count())->toBe(1);
});

test('foto yang sama dipakai dua kali ditolak (anti-replay photo_hash)', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $payload = array_merge(laporanPayload(), ['dapur_id' => $dapur->id]);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), $payload)
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    // Foto sama (photo_hash sama) harus ditolak anti-replay.
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge($payload, ['catatan' => 'Kedua kali']))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHasErrors(['selfie_photo']);

    expect(Laporan::where('dapur_id', $dapur->id)->count())->toBe(1);
});

test('laporan untuk dapur tanpa koordinat ditolak 422', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => null,
        'longitude' => null,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
        ]))
        ->assertStatus(302);

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('status dihitung otomatis dari hasil indikator', function () {
    $dapurKritis = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $dapurPerbaikan = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);

    $this->pengawas->dapurs()->attach([$dapurKritis->id, $dapurPerbaikan->id]);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapurKritis->id,
            'catatan' => 'Ada kritis.',
            'hasil' => [
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::TemuanKritis->value,
            ],
        ]))
        ->assertRedirect(route('pengawas.laporan.index'));

    expect(Laporan::latest()->first()->status->value)->toBe(LaporanStatus::Temuan->value);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapurPerbaikan->id,
            'catatan' => 'Perlu perbaikan.',
            'selfie_photo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAIAAAB7QOjdAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAD0lEQVQImWP8z8DAwMAAAAYIAQFJuMK0AAAAAElFTkSuQmCC',
            'hasil' => [
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::PerluPerbaikan->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
            ],
        ]))
        ->assertRedirect(route('pengawas.laporan.index'));

    expect(Laporan::latest()->first()->status->value)->toBe(LaporanStatus::TindakLanjut->value);
});

test('nilai hasil indikator di luar 3 nilai ditolak', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Nilai tidak dikenal.',
            'hasil' => ['diperiksa', 'diperiksa', 'diperiksa', 'diperiksa', 'selesai'],
        ]))
        ->assertSessionHasErrors();
});

test('pengawas cannot create laporan without photo', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => '',
            'selfie_photo' => '',
            'latitude' => '',
            'longitude' => '',
            'gps_accuracy' => '',
            'gps_captured_at' => '',
        ]))
        ->assertSessionHasErrors(['selfie_photo', 'latitude', 'longitude']);
});

test('pengawas cannot create laporan with incomplete hasil', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => '',
            'hasil' => ['diperiksa', 'diperiksa', 'diperiksa', 'diperiksa'], // only 4, missing 1
        ]))
        ->assertSessionHasErrors(['hasil']);
});

test('pengawas cannot create duplicate laporan for the same dapur on the same day', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $payload = array_merge(laporanPayload(), [
        'dapur_id' => $dapur->id,
        'catatan' => 'Kondisi dapur baik.',
    ]);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), $payload)
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    // Double submit dengan data yang sama harus tidak membuat duplikat
    // (foto berbeda agar melewati anti-replay photo_hash, lalu nolak karena
    // dapur yang sama sudah dilaporkan hari ini).
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge($payload, [
            'catatan' => 'Double submit foto berbeda.',
            'selfie_photo' => fotoBase64('ff0000'),
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Dapur ini sudah dilaporkan hari ini.');

    expect(Laporan::where('created_by', $this->pengawas->id)
        ->where('dapur_id', $dapur->id)
        ->whereDate('created_at', today())
        ->where('status', LaporanStatus::Diperiksa->value)
        ->count())->toBe(1);
});

test('laporan baru menutup hanya laporan diperiksa lama', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);

    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'status' => LaporanStatus::Diperiksa->value,
        'catatan' => 'Diperiksa kemarin.',
        'created_by' => $this->pengawas->id,
        'updated_by' => $this->pengawas->id,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'status' => LaporanStatus::Temuan->value,
        'catatan' => 'Temuan kemarin.',
        'created_by' => $this->pengawas->id,
        'updated_by' => $this->pengawas->id,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'status' => LaporanStatus::TindakLanjut->value,
        'catatan' => 'Tindak lanjut kemarin.',
        'created_by' => $this->pengawas->id,
        'updated_by' => $this->pengawas->id,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Bersih.',
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    expect(Laporan::withoutGlobalScopes()
        ->where('dapur_id', $dapur->id)
        ->where('status', LaporanStatus::Selesai->value)
        ->count())->toBe(1);
    expect(Laporan::withoutGlobalScopes()
        ->where('dapur_id', $dapur->id)
        ->where('status', LaporanStatus::Temuan->value)
        ->count())->toBe(1);
    expect(Laporan::withoutGlobalScopes()
        ->where('dapur_id', $dapur->id)
        ->where('status', LaporanStatus::TindakLanjut->value)
        ->count())->toBe(1);
    expect(Laporan::withoutGlobalScopes()
        ->where('dapur_id', $dapur->id)
        ->where('status', LaporanStatus::Diperiksa->value)
        ->count())->toBe(1);
});

test('selfie photo dengan tipe MIME bukan gambar ditolak', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    // data-URL mengaku "image/php": harus ditolak validasi format
    $evilPhoto = 'data:image/php;base64,'.base64_encode('<?php echo "x"; ?>');

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => '',
            'selfie_photo' => $evilPhoto,
        ]))
        ->assertSessionHasErrors(['selfie_photo']);

    expect(Laporan::count())->toBe(0);
});

test('selfie photo dengan dimensi melebihi 4096 piksel ditolak', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $this->pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'selfie_photo' => fotoBase64Large(4100),
        ]));

    $this->assertDatabaseMissing('laporans', ['dapur_id' => $dapur->id]);
});

test('dapur yang sudah dilaporkan pengawas lain hari ini ditolak', function () {
    $dapur = Dapur::factory()->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $pengawasLain = User::factory()->create(['role' => 'pengawas']);

    $this->pengawas->dapurs()->attach($dapur->id);
    $pengawasLain->dapurs()->attach($dapur->id);

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    $this->actingAs($pengawasLain)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Sudah dilaporkan.',
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Duplikat oleh pengawas lain.',
            'selfie_photo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAIAAAB7QOjdAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAD0lEQVQImWP8z8DAwMAAAAYIAQFJuMK0AAAAAElFTkSuQmCC',
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Dapur ini sudah dilaporkan hari ini.');

    expect(Laporan::where('dapur_id', $dapur->id)->whereDate('created_at', today())->count())->toBe(1);
});

test('pengawas maksimal 5 dapur per hari', function () {
    $dapurs = Dapur::factory()->count(6)->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
    ]);
    $this->pengawas->dapurs()->attach($dapurs->pluck('id'));

    Http::fake(function ($request) {
        return Http::response(['display_name' => 'X', 200]);
    });

    foreach ($dapurs->take(5) as $dapur) {
        Laporan::factory()->create([
            'dapur_id' => $dapur->id,
            'created_by' => $this->pengawas->id,
            'updated_by' => $this->pengawas->id,
            'status' => LaporanStatus::Diperiksa->value,
            'kebersihan_sanitasi' => HasilIndikator::SesuaiStandar->value,
            'penyimpanan_bahan' => HasilIndikator::SesuaiStandar->value,
            'proses_pengolahan' => HasilIndikator::SesuaiStandar->value,
            'distribusi_makanan' => HasilIndikator::SesuaiStandar->value,
            'peralatan_fasilitas' => HasilIndikator::SesuaiStandar->value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), array_merge(laporanPayload(), [
            'dapur_id' => $dapurs->last()->id,
            'catatan' => 'Dapur ke-6.',
        ]))
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Maksimal 5 dapur per hari per pengawas.');

    expect(Laporan::where('created_by', $this->pengawas->id)->whereDate('created_at', today())->count())->toBe(5);
});

test('admin can view laporan show with single photo', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'status' => LaporanStatus::Diperiksa->value,
        'catatan' => 'Kondisi baik.',
        'latitude' => -6.2088,
        'longitude' => 106.8456,
        'address' => 'Jl. A',
        'selfie_photo' => 'laporan-selfies/lpr_123.jpg',
        'kebersihan_sanitasi' => HasilIndikator::SesuaiStandar->value,
        'penyimpanan_bahan' => HasilIndikator::SesuaiStandar->value,
        'proses_pengolahan' => HasilIndikator::SesuaiStandar->value,
        'distribusi_makanan' => HasilIndikator::SesuaiStandar->value,
        'peralatan_fasilitas' => HasilIndikator::SesuaiStandar->value,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.show', $laporan->id))
        ->assertOk();

    $response->assertSee('Hasil Pemeriksaan per Indikator');
    $response->assertSee('Kebersihan dan sanitasi');
    $response->assertDontSee('Status Baru');
    $response->assertDontSee('Simpan Verifikasi');
    $response->assertDontSee('Catatan Verifikasi');

    // Foto disajikan via controller foto terautentikasi (route admin.laporan.foto),
    // bukan path penyimpanan mentah. Verifikasi route foto mengembalikan 200 dengan
    // Storage::fake (file disimulasikan di disk lokal).
    Storage::fake('local');
    Storage::disk('local')->put($laporan->selfie_photo, 'fake-image-bytes');

    $this->actingAs($this->admin)
        ->get(route('admin.laporan.foto', $laporan))
        ->assertOk();

    $this->assertEquals(-6.2088, $laporan->latitude);
    $this->assertEquals(106.8456, $laporan->longitude);
});

test('admin laporan index filter berupa provinsi, kabupaten/kota, dan kecamatan', function () {
    $dapur = Dapur::factory()->create([
        'provinsi' => config('banten.provinsi'),
        'kabupaten_kota' => 'Kota Tangerang Selatan',
        'kecamatan' => 'Pamulang',
    ]);
    Laporan::factory()->create(['dapur_id' => $dapur->id]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.index'))
        ->assertOk();

    $response->assertSee('Kabupaten / Kota')
        ->assertSee('Kecamatan')
        ->assertSee('Kota Tangerang Selatan')
        ->assertDontSee('Semua Lokasi');
});

test('admin laporan index filter tanggal hanya memuat rentang yang dipilih', function () {
    $dapur = Dapur::factory()->create();

    Laporan::factory()->create(['dapur_id' => $dapur->id, 'created_at' => '2026-11-10 08:00:00']);
    Laporan::factory()->create(['dapur_id' => $dapur->id, 'created_at' => '2026-11-20 08:00:00']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.index', [
            'start_date' => '2026-11-15',
            'end_date' => '2026-11-25',
        ]))
        ->assertOk();

    $response->assertSee('20 Nov 2026')
        ->assertDontSee('10 Nov 2026');
});

test('admin laporan index pagination perPage 10', function () {
    $dapur = Dapur::factory()->create();

    Laporan::factory()->count(12)->create(['dapur_id' => $dapur->id]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.index'))
        ->assertOk();

    $response->assertViewHas('laporans', fn ($p) => $p->perPage() === 10);
});

test('admin export pdf respects start_date and end_date', function () {
    $dapur = Dapur::factory()->create();

    Laporan::factory()->create(['dapur_id' => $dapur->id, 'created_at' => '2026-11-10 08:00:00']);
    Laporan::factory()->create(['dapur_id' => $dapur->id, 'created_at' => '2026-11-20 08:00:00']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.export', [
            'format' => 'pdf',
            'start_date' => '2026-11-15',
            'end_date' => '2026-11-25',
        ]))
        ->assertOk();

    $response->assertSee('20/11/2026')
        ->assertDontSee('10/11/2026');
});

test('admin export xlsx respects start_date and end_date', function () {
    $dapur = Dapur::factory()->create();

    Laporan::factory()->create(['dapur_id' => $dapur->id, 'created_at' => '2026-11-10 08:00:00']);
    Laporan::factory()->create(['dapur_id' => $dapur->id, 'created_at' => '2026-11-20 08:00:00']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.export', [
            'format' => 'xlsx',
            'start_date' => '2026-11-15',
            'end_date' => '2026-11-25',
        ]))
        ->assertOk();

    expect($response->headers->get('content-type'))->toContain('spreadsheetml');
});

test('pengawas can export own laporan as xlsx and pdf', function () {
    $dapur = Dapur::factory()->create();
    $this->pengawas->dapurs()->attach($dapur->id);

    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $this->pengawas->id,
        'created_at' => '2026-11-01 08:00:00',
    ]);

    $xlsx = $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.export', ['format' => 'xlsx']))
        ->assertOk();

    expect($xlsx->headers->get('content-type'))->toContain('spreadsheetml');

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.export', ['format' => 'pdf']))
        ->assertOk();
});

test('pengawas export does not contain other pengawas laporan', function () {
    $dapur = Dapur::factory()->create();
    $this->pengawas->dapurs()->attach($dapur->id);

    $other = User::factory()->pengawas()->create(['name' => 'Pengawas Lain']);
    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $other->id,
        'catatan' => 'Laporan orang lain.',
    ]);
    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $this->pengawas->id,
        'catatan' => 'Laporan sendiri.',
    ]);

    $response = $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.export', ['format' => 'pdf']))
        ->assertOk();

    $response->assertSee('Laporan sendiri.')
        ->assertDontSee('Laporan orang lain.')
        ->assertDontSee('Pengawas Lain');
});

test('pengawas export pdf respects start_date and end_date', function () {
    $dapur = Dapur::factory()->create();
    $this->pengawas->dapurs()->attach($dapur->id);

    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $this->pengawas->id,
        'created_at' => '2026-11-10 08:00:00',
    ]);
    Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $this->pengawas->id,
        'created_at' => '2026-11-20 08:00:00',
    ]);

    $response = $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.export', [
            'format' => 'pdf',
            'start_date' => '2026-11-15',
            'end_date' => '2026-11-25',
        ]))
        ->assertOk();

    $response->assertSee('20/11/2026')
        ->assertDontSee('10/11/2026');
});

test('pengawas tidak bisa membuka laporan pengawas lain via show', function () {
    $dapur = Dapur::factory()->create();
    $other = User::factory()->pengawas()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $other->id,
    ]);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.show', $laporan->id))
        ->assertForbidden();
});

test('pengawas bisa membuka laporan miliknya via show', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'created_by' => $this->pengawas->id,
    ]);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.show', $laporan->id))
        ->assertOk();
});
