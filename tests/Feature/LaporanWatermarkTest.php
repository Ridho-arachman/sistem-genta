<?php

use App\Enums\HasilIndikator;
use App\Http\Controllers\LaporanController;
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

/*
|--------------------------------------------------------------------------
| Regression FIX-2: overflow teks watermark saat alamat panjang.
|--------------------------------------------------------------------------
|
| Test di bawah memanggil LaporanController::watermarkSelfie() langsung via
| reflection (rendering murni, deterministik: $waktu diumpankan eksplisit, tanpa
| DB/HTTP) supaya logika pemotongan address teruji cepat & numerik. Integrasi
| address -> watermark -> storage tetap dicakup test HTTP di atas.
|
*/

/** JPEG hitam pekat (byte mentah, tanpa data-URL) untuk input watermarkSelfie(). */
function jpegHitam(int $width, int $height): string
{
    $im = imagecreatetruecolor($width, $height);
    $hitam = imagecolorallocate($im, 0, 0, 0);
    imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $hitam);
    ob_start();
    imagejpeg($im, null, 90);
    $bytes = ob_get_clean();
    imagedestroy($im);

    return $bytes;
}

/**
 * Replikasi logika fit produksi untuk mengetahui teks watermark yang diharapkan:
 * skeleton (semua segmen kecuali address), budget address, pemotongan '...', dan
 * offset x tiap segmen. Mengembalikan array metadata segmen.
 *
 * @return array{text: string, alamat: string, alamatTruncated: bool, alamatX: int,
 *               waktuStr: string, waktuX: int, dapurStr: string, dapurX: int,
 *               endX: int, font: int, alamatBudget: int}
 */
function expectedWatermark(string $address, string $dapurName, float $lat, float $lng, float $acc, float $dist, Carbon $waktu, int $width): array
{
    $latStr = number_format($lat, 6);
    $lngStr = number_format($lng, 6);
    $waktuStr = $waktu->format('d M Y H:i');
    $dapurDisplay = htmlspecialchars_decode($dapurName, ENT_QUOTES);
    $alamat = $address !== null && $address !== '' ? $address : '-';

    $format = 'Terverifikasi server | %s | %s,%s | akurasi %.0f m | jarak %.0f m | %s | %s';
    $fixedLen = strlen(sprintf($format, '', $latStr, $lngStr, $acc, $dist, $waktuStr, $dapurDisplay));

    $availablePx = $width - 10 - 10;
    $font = 2;
    if ($fixedLen * imagefontwidth($font) > $availablePx) {
        $font = 1;
    }
    $charW = imagefontwidth($font);
    $availableChars = intdiv($availablePx, $charW);
    $alamatBudget = $availableChars - $fixedLen;
    $alamatAsli = $alamat;
    if ($alamatBudget >= 1 && strlen($alamat) > $alamatBudget) {
        $alamat = substr($alamat, 0, max(1, $alamatBudget - 3)).'...';
    }

    $prefix = 'Terverifikasi server | ';
    $part1 = $prefix.$alamat;
    $part2 = ' | '.$latStr.','.$lngStr;
    $part3 = ' | akurasi '.sprintf('%.0f', $acc).' m';
    $part4 = ' | jarak '.sprintf('%.0f', $dist).' m';
    $part5 = ' | '.$waktuStr;
    $part6 = ' | '.$dapurDisplay;
    $text = $part1.$part2.$part3.$part4.$part5.$part6;

    return [
        'text' => $text,
        'alamat' => $alamat,
        'alamatTruncated' => $alamat !== $alamatAsli,
        'alamatX' => 10 + $charW * strlen($prefix),
        'waktuStr' => $waktuStr,
        'waktuX' => 10 + $charW * (strlen($part1.$part2.$part3.$part4) + 3),
        'dapurStr' => $dapurDisplay,
        'dapurX' => 10 + $charW * (strlen($part1.$part2.$part3.$part4.$part5) + 3),
        'endX' => 10 + $charW * strlen($text),
        'font' => $font,
        'alamatBudget' => $alamatBudget,
    ];
}

/**
 * Ink-match: render $text dengan font/ukuran produksi pada kanvas referensi kecil
 * di offset ($offsetX, $offsetY), lalu hitung persentase piksel glyph yang juga
 * putih di $img. Kanvas referensi kecil sehingga cepat untuk foto besar.
 */
function inkMatchRate($img, string $text, int $font, int $offsetX, int $offsetY): float
{
    if ($text === '') {
        return 0.0;
    }
    $charW = imagefontwidth($font);
    $charH = imagefontheight($font);
    $ref = imagecreatetruecolor(strlen($text) * $charW + 2, $charH + 2);
    $putih = imagecolorallocate($ref, 255, 255, 255);
    imagestring($ref, $font, 0, 0, $text, $putih);

    $imgW = imagesx($img);
    $imgH = imagesy($img);
    $matched = 0;
    $total = 0;
    for ($ry = 0; $ry < imagesy($ref); $ry++) {
        $y = $offsetY + $ry;
        for ($rx = 0; $rx < imagesx($ref); $rx++) {
            if ((imagecolorat($ref, $rx, $ry) & 0xFFFFFF) !== 0xFFFFFF) {
                continue;
            }
            $total++;
            $x = $offsetX + $rx;
            if ($x < 0 || $x >= $imgW || $y < 0 || $y >= $imgH) {
                continue; // glyph di luar gambar -> tidak match
            }
            $rgb = imagecolorat($img, $x, $y);
            if ((($rgb >> 16) & 0xFF) >= 200 && (($rgb >> 8) & 0xFF) >= 200 && ($rgb & 0xFF) >= 200) {
                $matched++;
            }
        }
    }
    imagedestroy($ref);

    return $total === 0 ? 0.0 : $matched / $total;
}

/** Cari kolom piksel putih (teks) paling kanan pada region bar [y0, y1). -1 bila kosong. */
function rightmostWhiteX($img, int $y0, int $y1): int
{
    $imgW = imagesx($img);
    $imgH = imagesy($img);
    for ($x = $imgW - 1; $x >= 0; $x--) {
        for ($y = max(0, $y0); $y < min($imgH, $y1); $y++) {
            $rgb = imagecolorat($img, $x, $y);
            if ((($rgb >> 16) & 0xFF) >= 200 && (($rgb >> 8) & 0xFF) >= 200 && ($rgb & 0xFF) >= 200) {
                return $x;
            }
        }
    }

    return -1;
}

/** Panggil LaporanController::watermarkSelfie() (private) via reflection. */
function renderWatermark(string $jpegBytes, float $lat, float $lng, float $acc, float $dist, string $dapurName, ?string $address, Carbon $waktu): string
{
    $controller = new LaporanController;
    $method = new ReflectionMethod($controller, 'watermarkSelfie');

    return $method->invoke($controller, $jpegBytes, $lat, $lng, $acc, $dist, $dapurName, $address, $waktu);
}

$alamat500 = substr(str_repeat('Jl. Watermark Uji Panjang No 123 RT005 RW010 Kelurahan Cipocok Jaya Kecamatan Serang Kota Serang Banten ', 8), 0, 500);
$dapurUji = 'Dapur Uji Watermark';
$koordinatUji = [-6.1352, 106.1568, 10.0, 12.0];
$waktuUji = fn () => Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

test('FIX-2 alamat 500 char dipotong dengan ... dan seluruh teks muat di lebar 1280', function () use ($alamat500, $dapurUji, $koordinatUji, $waktuUji) {
    [$lat, $lng, $acc, $dist] = $koordinatUji;
    $waktu = $waktuUji();
    $width = 1280;
    $height = 480;

    $img = imagecreatefromstring(renderWatermark(jpegHitam($width, $height), $lat, $lng, $acc, $dist, $dapurUji, $alamat500, $waktu));
    $this->assertNotFalse($img);
    $this->assertEquals($width, imagesx($img));

    $exp = expectedWatermark($alamat500, $dapurUji, $lat, $lng, $acc, $dist, $waktu, $width);
    $offsetY = imagesy($img) - 34;   // bar mulai di imagesy-44; teks di +10
    $barY0 = imagesy($img) - 44;
    $barY1 = imagesy($img);

    // (a) muat: x akhir teks <= lebar gambar + bukti piksel tidak menabrak tepi kanan.
    $this->assertLessThanOrEqual($width, $exp['endX'], 'endX melebihi lebar gambar (desain tidak muat)');
    $rightmost = rightmostWhiteX($img, $barY0, $barY1);
    $this->assertGreaterThanOrEqual(0, $rightmost, 'tidak ada teks ter-render di bar');
    $this->assertLessThanOrEqual($width - 5, $rightmost, "teks menabrak tepi kanan (overflow/clip): rightmost={$rightmost}, width={$width}");

    // (b) segmen alamat terpotong dan berakhir dengan '...' (ASCII).
    $this->assertTrue($exp['alamatTruncated'], 'alamat 500 char seharusnya terpotong');
    $this->assertStringEndsWith('...', $exp['alamat']);
    $this->assertLessThanOrEqual($exp['alamatBudget'], strlen($exp['alamat']), 'alamat terpotong melebihi budget');
    $rateAlamat = inkMatchRate($img, $exp['alamat'], $exp['font'], $exp['alamatX'], $offsetY);
    $this->assertGreaterThanOrEqual(0.75, $rateAlamat, "ink-match alamat terpotong hanya {$rateAlamat}");

    // (c) segmen tanggal + nama dapur tetap ter-render utuh (ink-match).
    $rateWaktu = inkMatchRate($img, $exp['waktuStr'], $exp['font'], $exp['waktuX'], $offsetY);
    $rateDapur = inkMatchRate($img, $exp['dapurStr'], $exp['font'], $exp['dapurX'], $offsetY);
    $this->assertGreaterThanOrEqual(0.75, $rateWaktu, "ink-match tanggal hanya {$rateWaktu}");
    $this->assertGreaterThanOrEqual(0.75, $rateDapur, "ink-match nama dapur hanya {$rateDapur}");

    imagedestroy($img);
});

test('FIX-2 alamat 500 char muat tanpa clip segmen akhir di foto potret 3000x4000', function () use ($alamat500, $dapurUji, $koordinatUji, $waktuUji) {
    [$lat, $lng, $acc, $dist] = $koordinatUji;
    $waktu = $waktuUji();
    $width = 3000;
    $height = 4000;

    $img = imagecreatefromstring(renderWatermark(jpegHitam($width, $height), $lat, $lng, $acc, $dist, $dapurUji, $alamat500, $waktu));
    $this->assertNotFalse($img);
    $this->assertEquals($width, imagesx($img));
    $this->assertEquals($height + 44, imagesy($img));

    $exp = expectedWatermark($alamat500, $dapurUji, $lat, $lng, $acc, $dist, $waktu, $width);
    $offsetY = imagesy($img) - 34;
    $barY0 = imagesy($img) - 44;
    $barY1 = imagesy($img);

    // (a) muat + tidak clip di tepi kanan.
    $this->assertLessThanOrEqual($width, $exp['endX']);
    $rightmost = rightmostWhiteX($img, $barY0, $barY1);
    $this->assertLessThanOrEqual($width - 5, $rightmost, "overflow di lebar 3000: rightmost={$rightmost}");

    // (b) alamat terpotong dengan '...'.
    $this->assertTrue($exp['alamatTruncated']);
    $this->assertStringEndsWith('...', $exp['alamat']);
    $rateAlamat = inkMatchRate($img, $exp['alamat'], $exp['font'], $exp['alamatX'], $offsetY);
    $this->assertGreaterThanOrEqual(0.75, $rateAlamat, "ink-match alamat hanya {$rateAlamat}");

    // (c) tanggal + nama dapur utuh.
    $rateWaktu = inkMatchRate($img, $exp['waktuStr'], $exp['font'], $exp['waktuX'], $offsetY);
    $rateDapur = inkMatchRate($img, $exp['dapurStr'], $exp['font'], $exp['dapurX'], $offsetY);
    $this->assertGreaterThanOrEqual(0.75, $rateWaktu, "ink-match tanggal hanya {$rateWaktu}");
    $this->assertGreaterThanOrEqual(0.75, $rateDapur, "ink-match nama dapur hanya {$rateDapur}");

    imagedestroy($img);
});

test('FIX-2 alamat pendek dalam budget tidak dipotong (tanpa ...)', function () use ($dapurUji, $koordinatUji, $waktuUji) {
    [$lat, $lng, $acc, $dist] = $koordinatUji;
    $waktu = $waktuUji();
    $width = 1280;
    $height = 480;
    $alamatPendek = 'Jl. Watermark Uji No 12, Kota Serang, Banten';

    $img = imagecreatefromstring(renderWatermark(jpegHitam($width, $height), $lat, $lng, $acc, $dist, $dapurUji, $alamatPendek, $waktu));
    $this->assertNotFalse($img);

    $exp = expectedWatermark($alamatPendek, $dapurUji, $lat, $lng, $acc, $dist, $waktu, $width);
    $offsetY = imagesy($img) - 34;

    // (d) alamat pendek <= budget: tidak dipotong, tidak ada '...', tercetak utuh.
    $this->assertFalse($exp['alamatTruncated'], 'alamat pendek tidak boleh dipotong');
    $this->assertEquals($alamatPendek, $exp['alamat']);
    $this->assertStringNotContainsString('...', $exp['alamat']);
    $this->assertLessThanOrEqual($width, $exp['endX']);
    $rateAlamat = inkMatchRate($img, $exp['alamat'], $exp['font'], $exp['alamatX'], $offsetY);
    $this->assertGreaterThanOrEqual(0.75, $rateAlamat, "ink-match alamat pendek hanya {$rateAlamat}");

    imagedestroy($img);
});

test('FIX-2 gambar sempit menurunkan font ke 1 agar skeleton tetap muat (edge ekstrem)', function () use ($alamat500, $dapurUji, $koordinatUji, $waktuUji) {
    [$lat, $lng, $acc, $dist] = $koordinatUji;
    $waktu = $waktuUji();
    $width = 650; // < 716px: skeleton font-2 tidak muat -> font 1
    $height = 400;

    $img = imagecreatefromstring(renderWatermark(jpegHitam($width, $height), $lat, $lng, $acc, $dist, $dapurUji, $alamat500, $waktu));
    $this->assertNotFalse($img);

    $exp = expectedWatermark($alamat500, $dapurUji, $lat, $lng, $acc, $dist, $waktu, $width);
    $offsetY = imagesy($img) - 34;
    $barY0 = imagesy($img) - 44;
    $barY1 = imagesy($img);

    // Font turun ke 1, dan teks tetap muat (tidak clip).
    $this->assertEquals(1, $exp['font'], 'gambar sempit seharusnya memakai font 1');
    $this->assertLessThanOrEqual($width, $exp['endX']);
    $rightmost = rightmostWhiteX($img, $barY0, $barY1);
    $this->assertLessThanOrEqual($width - 5, $rightmost, "overflow di lebar {$width}: rightmost={$rightmost}");

    imagedestroy($img);
});
