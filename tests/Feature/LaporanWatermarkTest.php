<?php

use App\Enums\HasilIndikator;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * JPEG hitam pekat (dimensi foto kamera HP) — kontras maksimum untuk
 * membedakan piksel teks watermark putih di dalam bar gelap.
 */
function fotoHitamBase64(int $width = 1280, int $height = 480): string
{
    $im = imagecreatetruecolor($width, $height);
    $hitam = imagecolorallocate($im, 0, 0, 0);
    imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $hitam);
    ob_start();
    imagejpeg($im, null, 90);
    $jpeg = ob_get_clean();
    imagedestroy($im);

    return 'data:image/jpeg;base64,'.base64_encode($jpeg);
}

test('address hasil reverse geocode tercetak di area watermark foto', function () {
    $address = 'Jl. Watermark Uji No 12, Kota Serang, Banten';

    $dapur = Dapur::factory()->create([
        'nama' => 'Dapur Uji Watermark',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);

    $pengawas = User::factory()->create(['role' => 'pengawas']);
    $pengawas->dapurs()->attach($dapur->id);

    Http::fake(function ($request) use ($address) {
        return Http::response(['display_name' => $address], 200);
    });

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'selfie_photo' => fotoHitamBase64(),
            'latitude' => -6.1352,
            'longitude' => 106.1568,
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
            'hasil' => array_fill(0, 5, HasilIndikator::SesuaiStandar->value),
        ])
        ->assertRedirect(route('pengawas.laporan.index'));

    $laporan = Laporan::latest()->first();
    $this->assertNotNull($laporan);
    $this->assertEquals($address, $laporan->address);

    // File di disk privat harus versi watermark: tinggi bertambah 44px bar teks.
    $bytes = Storage::disk('local')->get($laporan->selfie_photo);
    $img = imagecreatefromstring($bytes);
    $this->assertNotFalse($img);
    $this->assertEquals(1280, imagesx($img));
    $this->assertEquals(480 + 44, imagesy($img));

    // Bukti numerik 1: ada piksel teks putih di area bar (y >= 480).
    $whitePixels = 0;
    for ($y = 480; $y < imagesy($img); $y++) {
        for ($x = 0; $x < imagesx($img); $x++) {
            $rgb = imagecolorat($img, $x, $y);
            if ((($rgb >> 16) & 0xFF) >= 200 && (($rgb >> 8) & 0xFF) >= 200 && ($rgb & 0xFF) >= 200) {
                $whitePixels++;
            }
        }
    }
    $this->assertGreaterThan(0, $whitePixels, 'Tidak ada piksel teks putih di bar watermark');

    // Bukti numerik 2: address tercetak di bar. Render address dengan font & warna
    // yang sama pada posisi produksi (setelah prefix "Terverifikasi server | "),
    // lalu hitung berapa persen piksel glyph-nya putih di hasil JPEG.
    $offsetX = 10 + imagefontwidth(2) * strlen('Terverifikasi server | ');
    $offsetY = 480 + 10;

    $ref = imagecreatetruecolor(1280, 524);
    $putih = imagecolorallocate($ref, 255, 255, 255);
    imagestring($ref, 2, $offsetX, $offsetY, $address, $putih);

    $inkMatched = 0;
    $inkTotal = 0;
    for ($y = 0; $y < 524; $y++) {
        for ($x = 0; $x < 1280; $x++) {
            if ((imagecolorat($ref, $x, $y) & 0xFFFFFF) !== 0xFFFFFF) {
                continue;
            }
            $inkTotal++;
            $rgb = imagecolorat($img, $x, $y);
            if ((($rgb >> 16) & 0xFF) >= 200 && (($rgb >> 8) & 0xFF) >= 200 && ($rgb & 0xFF) >= 200) {
                $inkMatched++;
            }
        }
    }
    imagedestroy($ref);
    imagedestroy($img);

    $this->assertGreaterThan(0, $inkTotal);
    $matchRate = $inkMatched / $inkTotal;
    $this->assertGreaterThanOrEqual(
        0.75,
        $matchRate,
        "Piksel address di bar watermark hanya {$matchRate} — address tidak tercetak"
    );

    Storage::disk('local')->delete($laporan->selfie_photo);
});
