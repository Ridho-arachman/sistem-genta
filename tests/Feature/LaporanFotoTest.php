<?php

use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->pengawas = User::factory()->create(['role' => 'pengawas']);
    $this->pengawasLain = User::factory()->create(['role' => 'pengawas']);
});

test('admin bisa lihat foto laporan dari disk privat', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => 'laporan-selfies/lpr_admin.jpg',
        'created_by' => $this->admin->id,
    ]);
    Storage::disk('local')->put('laporan-selfies/lpr_admin.jpg', 'fake-image-bytes');

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.foto', $laporan))
        ->assertOk();

    $response->assertHeader('Cache-Control', 'no-store, private');
});

test('pengawas pemilik bisa lihat foto laporan miliknya', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => 'laporan-selfies/lpr_owner.jpg',
        'created_by' => $this->pengawas->id,
    ]);
    Storage::disk('local')->put('laporan-selfies/lpr_owner.jpg', 'fake-image-bytes');

    $this->actingAs($this->pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.foto', $laporan))
        ->assertOk();
});

test('pengawas lain tidak boleh lihat foto laporan orang lain', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => 'laporan-selfies/lpr_other.jpg',
        'created_by' => $this->pengawas->id,
    ]);
    Storage::disk('local')->put('laporan-selfies/lpr_other.jpg', 'fake-image-bytes');

    $this->actingAs($this->pengawasLain)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.laporan.foto', $laporan))
        ->assertForbidden();
});

test('tamu dialihkan ke login saat meminta foto', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => 'laporan-selfies/lpr_guest.jpg',
    ]);
    Storage::disk('local')->put('laporan-selfies/lpr_guest.jpg', 'fake-image-bytes');

    $this->get(route('admin.laporan.foto', $laporan))
        ->assertStatus(302);
});

test('foto WebP disajikan dengan Content-Type image/webp', function () {
    $dapur = Dapur::factory()->create();
    $webp = webpTestBytes();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => 'laporan-selfies/lpr_webp.webp',
        'created_by' => $this->admin->id,
    ]);
    Storage::disk('local')->put('laporan-selfies/lpr_webp.webp', $webp);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.laporan.foto', $laporan))
        ->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('image/webp');
    expect($response->getContent())->toBe($webp);
});

test('foto yang tidak ada di disk mengembalikan 404', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => 'laporan-selfies/lpr_missing.jpg',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.laporan.foto', $laporan))
        ->assertNotFound();
});

test('laporan tanpa selfie_photo mengembalikan 404', function () {
    $dapur = Dapur::factory()->create();
    $laporan = Laporan::factory()->create([
        'dapur_id' => $dapur->id,
        'selfie_photo' => null,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.laporan.foto', $laporan))
        ->assertNotFound();
});

function webpTestBytes(int $width = 64, int $height = 64): string
{
    $im = imagecreatetruecolor($width, $height);
    $color = imagecolorallocate($im, 10, 20, 30);
    imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $color);
    ob_start();
    imagewebp($im, null, 82);
    $bytes = ob_get_clean();
    imagedestroy($im);

    return $bytes;
}
