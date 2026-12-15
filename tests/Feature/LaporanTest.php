<?php

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->pengawas = User::factory()->create(['role' => 'pengawas']);
});

test('pengawas can create laporan with single photo and GPS via mobile app', function () {
    $dapur = Dapur::factory()->create();

    // Assign dapur to pengawas via dapur_user pivot
    $this->pengawas->dapurs()->attach($dapur->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->withoutMiddleware();

    $response = $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'kategori' => 'Kebersihan dan sanitasi',
            'catatan' => 'Kondisi dapur baik.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    $laporan = Laporan::latest()->first();
    $this->assertNotNull($laporan);
    $this->assertEquals($dapur->id, $laporan->dapur_id);
    $this->assertEquals(LaporanStatus::Diperiksa->value, $laporan->status->value);
    $this->assertEquals(-6.208800, $laporan->latitude);
    $this->assertEquals(106.845600, $laporan->longitude);
    $this->assertEquals('Jl. A', $laporan->address);
    $this->assertNotNull($laporan->selfie_photo);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->kebersihan_sanitasi->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->penyimpanan_bahan->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->proses_pengolahan->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->distribusi_makanan->value);
    $this->assertEquals(HasilIndikator::SesuaiStandar->value, $laporan->peralatan_fasilitas->value);
});

test('status dihitung otomatis dari hasil indikator', function () {
    $dapurKritis = Dapur::factory()->create();
    $dapurPerbaikan = Dapur::factory()->create();

    $this->pengawas->dapurs()->attach([$dapurKritis->id, $dapurPerbaikan->id]);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    // Ada temuan kritis -> status temuan
    $this->withoutMiddleware();
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapurKritis->id,
            'catatan' => 'Ada kritis.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::TemuanKritis->value,
            ],
        ])
        ->assertRedirect(route('pengawas.laporan.index'));

    expect(Laporan::latest()->first()->status->value)->toBe(LaporanStatus::Temuan->value);

    // Ada perlu perbaikan, tanpa kritis -> status tindak lanjut
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapurPerbaikan->id,
            'catatan' => 'Perlu perbaikan.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. B',
            'hasil' => [
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::PerluPerbaikan->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
                HasilIndikator::SesuaiStandar->value,
            ],
        ])
        ->assertRedirect(route('pengawas.laporan.index'));

    expect(Laporan::latest()->first()->status->value)->toBe(LaporanStatus::TindakLanjut->value);
});

test('nilai hasil indikator di luar 3 nilai ditolak', function () {
    $dapur = Dapur::factory()->create();
    $this->pengawas->dapurs()->attach($dapur->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->withoutMiddleware();
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Nilai tidak dikenal.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => ['diperiksa', 'diperiksa', 'diperiksa', 'diperiksa', 'selesai'],
        ])
        ->assertSessionHasErrors();
});

test('pengawas cannot create laporan without photo', function () {
    $dapur = Dapur::factory()->create();

    // Assign dapur to pengawas via dapur_user pivot
    $this->pengawas->dapurs()->attach($dapur->id);

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => '',
            'selfie_photo' => '',
            'latitude' => '',
            'longitude' => '',
            'address' => '',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertSessionHasErrors(['selfie_photo', 'latitude', 'longitude', 'address']);
});

test('pengawas cannot create laporan with incomplete hasil', function () {
    $dapur = Dapur::factory()->create();

    // Assign dapur to pengawas via dapur_user pivot
    $this->pengawas->dapurs()->attach($dapur->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => '',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => ['diperiksa', 'diperiksa', 'diperiksa', 'diperiksa'], // only 4, missing 1
        ])
        ->assertSessionHasErrors(['hasil']);
});

test('pengawas cannot create duplicate laporan for the same dapur on the same day', function () {
    $dapur = Dapur::factory()->create();

    $this->pengawas->dapurs()->attach($dapur->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $payload = [
        'dapur_id' => $dapur->id,
        'catatan' => 'Kondisi dapur baik.',
        'selfie_photo' => $photoBase64,
        'latitude' => -6.208800,
        'longitude' => 106.845600,
        'address' => 'Jl. A',
        'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
    ];

    $this->withoutMiddleware();

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), $payload)
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    // Double submit dengan data yang sama harus tidak membuat duplikat.
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), $payload)
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Dapur ini sudah dilaporkan hari ini.');

    expect(Laporan::where('created_by', $this->pengawas->id)
        ->where('dapur_id', $dapur->id)
        ->whereDate('created_at', today())
        ->where('status', LaporanStatus::Diperiksa->value)
        ->count())->toBe(1);
});

test('laporan baru menutup hanya laporan diperiksa lama', function () {
    $dapur = Dapur::factory()->create();

    $this->pengawas->dapurs()->attach($dapur->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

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

    $this->withoutMiddleware();
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Bersih.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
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
    $dapur = Dapur::factory()->create();
    $this->pengawas->dapurs()->attach($dapur->id);

    // data-URL mengaku "image/php": harus ditolak validasi format
    $evilPhoto = 'data:image/php;base64,'.base64_encode('<?php echo "x"; ?>');

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => '',
            'selfie_photo' => $evilPhoto,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertSessionHasErrors(['selfie_photo']);

    expect(Laporan::count())->toBe(0);
});

test('dapur yang sudah dilaporkan pengawas lain hari ini ditolak', function () {
    $dapur = Dapur::factory()->create();
    $pengawasLain = User::factory()->create(['role' => 'pengawas']);

    $this->pengawas->dapurs()->attach($dapur->id);
    $pengawasLain->dapurs()->attach($dapur->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->withoutMiddleware();
    $this->actingAs($pengawasLain)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Sudah dilaporkan.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'catatan' => 'Duplikat oleh pengawas lain.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Dapur ini sudah dilaporkan hari ini.');

    expect(Laporan::where('dapur_id', $dapur->id)->whereDate('created_at', today())->count())->toBe(1);
});

test('pengawas maksimal 5 dapur per hari', function () {
    $dapurs = Dapur::factory()->count(6)->create();
    $this->pengawas->dapurs()->attach($dapurs->pluck('id'));

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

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

    $this->withoutMiddleware();
    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapurs->last()->id,
            'catatan' => 'Dapur ke-6.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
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
        'selfie_photo' => 'laporans/1/photos/photo-1.jpg',
        'kebersihan_sanitasi' => HasilIndikator::SesuaiStandar->value,
        'penyimpanan_bahan' => HasilIndikator::SesuaiStandar->value,
        'proses_pengolahan' => HasilIndikator::SesuaiStandar->value,
        'distribusi_makanan' => HasilIndikator::SesuaiStandar->value,
        'peralatan_fasilitas' => HasilIndikator::SesuaiStandar->value,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.show', $laporan->id))
        ->assertOk();

    $response->assertSee($laporan->selfie_photo);
    $response->assertSee('Hasil Pemeriksaan per Indikator');
    $response->assertSee('Kebersihan dan sanitasi');
    $response->assertDontSee('Status Baru');
    $response->assertDontSee('Simpan Verifikasi');
    $response->assertDontSee('Catatan Verifikasi');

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
