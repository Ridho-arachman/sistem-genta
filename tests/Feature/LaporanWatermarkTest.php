<?php

use App\Enums\HasilIndikator;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use App\Services\LaporanWatermarkService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

const WM_KOORDINAT = [-6.1352, 106.1568];

const WM_TILE_COLORS = [
    '0-0' => [40, 120, 200],
    '1-0' => [40, 180, 90],
    '0-1' => [220, 170, 40],
    '1-1' => [150, 90, 200],
];

beforeEach(function () {
    Storage::disk('local')->deleteDirectory((string) config('geotag.osm_tile_cache_path', 'osm-tiles'));
    Carbon::setTestNow();
});

afterEach(function () {
    Storage::disk('local')->deleteDirectory((string) config('geotag.osm_tile_cache_path', 'osm-tiles'));
    $this->laporanFoto ??= null;
    if (is_string($this->laporanFoto ?? null)) {
        Storage::disk('local')->delete($this->laporanFoto);
    }
    Carbon::setTestNow();
});

function wmJpegBytes(int $width, int $height, array $rgb = [18, 22, 30]): string
{
    $im = imagecreatetruecolor($width, $height);
    $color = imagecolorallocate($im, $rgb[0], $rgb[1], $rgb[2]);
    imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $color);
    ob_start();
    imagejpeg($im, null, 90);
    $bytes = ob_get_clean();
    imagedestroy($im);

    return $bytes;
}

function wmJpegBase64(int $width, int $height, array $rgb = [18, 22, 30]): string
{
    return 'data:image/jpeg;base64,'.base64_encode(wmJpegBytes($width, $height, $rgb));
}

function wmPngTile(int $r, int $g, int $b): string
{
    $im = imagecreatetruecolor(256, 256);
    $color = imagecolorallocate($im, $r, $g, $b);
    imagefilledrectangle($im, 0, 0, 255, 255, $color);
    ob_start();
    imagepng($im);
    $png = ob_get_clean();
    imagedestroy($im);

    return $png;
}

/** @return array{0:int,1:int} */
function wmStartTile(float $latitude, float $longitude, int $zoom = 16): array
{
    $n = 2 ** $zoom;
    $xFloat = ($longitude + 180.0) / 360.0 * $n;
    $latRad = deg2rad($latitude);
    $yFloat = (1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0 * $n;

    return [(int) floor($xFloat - 0.5), (int) floor($yFloat - 0.5)];
}

function wmFakeHttp(?string $address = 'Jl. Raya Kasemen No. 12, Kota Serang, Banten', int $tileStatus = 200): void
{
    [$startX, $startY] = wmStartTile(WM_KOORDINAT[0], WM_KOORDINAT[1]);
    $tiles = [];
    foreach (WM_TILE_COLORS as $key => [$r, $g, $b]) {
        $tiles[$key] = wmPngTile($r, $g, $b);
    }

    Http::fake(function ($request) use ($address, $tileStatus, $startX, $startY, $tiles) {
        $url = $request->url();
        if (str_contains($url, 'tile.openstreetmap.org')) {
            if ($tileStatus !== 200) {
                return Http::response('unavailable', $tileStatus);
            }
            preg_match('#/(\d+)/(\d+)/(\d+)\.png#', $url, $matches);
            $key = ((int) ($matches[2] ?? 0) - $startX).'-'.((int) ($matches[3] ?? 0) - $startY);
            if (! isset($tiles[$key])) {
                return Http::response('', 404);
            }

            return Http::response($tiles[$key], 200, ['Content-Type' => 'image/png']);
        }

        if ($address === null) {
            return Http::response([], 200);
        }

        return Http::response(['display_name' => $address], 200);
    });
}

function wmService(): LaporanWatermarkService
{
    return new LaporanWatermarkService;
}

function wmLinesOfKind(array $layout, string $kind): array
{
    return array_values(array_filter($layout['lines'], fn (array $line): bool => $line['kind'] === $kind));
}

function wmLineText(array $layout, string $kind): string
{
    $lines = wmLinesOfKind($layout, $kind);
    expect($lines)->not->toBeEmpty("Tidak ada baris dengan kind {$kind}");

    return implode(' ', array_map(fn (array $line): string => $line['text'], $lines));
}

function wmInkMatch(GdImage $image, string $text, int $x, int $y, int $scale, int $font, array $expectedRgb, int $tolerance = 100): float
{
    if ($text === '') {
        return 0.0;
    }
    $fontWidth = imagefontwidth($font);
    $fontHeight = imagefontheight($font);
    $baseWidth = strlen($text) * $fontWidth;

    $ref = imagecreatetruecolor(max(1, $baseWidth), $fontHeight);
    $black = imagecolorallocate($ref, 0, 0, 0);
    imagefilledrectangle($ref, 0, 0, max(0, $baseWidth - 1), $fontHeight - 1, $black);
    $white = imagecolorallocate($ref, 255, 255, 255);
    imagestring($ref, $font, 0, 0, $text, $white);

    $imageWidth = imagesx($image);
    $imageHeight = imagesy($image);
    $offset = intdiv(max(1, $scale), 2);
    $total = 0;
    $matched = 0;

    for ($ry = 0; $ry < $fontHeight; $ry++) {
        for ($rx = 0; $rx < $baseWidth; $rx++) {
            if ((imagecolorat($ref, $rx, $ry) & 0xFFFFFF) !== 0xFFFFFF) {
                continue;
            }
            $total++;
            $px = $x + $rx * $scale + $offset;
            $py = $y + $ry * $scale + $offset;
            if ($px < 0 || $px >= $imageWidth || $py < 0 || $py >= $imageHeight) {
                continue;
            }
            $rgb = imagecolorat($image, $px, $py);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            if (abs($r - $expectedRgb[0]) <= $tolerance
                && abs($g - $expectedRgb[1]) <= $tolerance
                && abs($b - $expectedRgb[2]) <= $tolerance) {
                $matched++;
            }
        }
    }
    imagedestroy($ref);

    return $total > 0 ? $matched / $total : 0.0;
}

function wmAssertAllTextRendered(GdImage $image, array $layout): void
{
    foreach ($layout['lines'] as $line) {
        $rate = wmInkMatch($image, $line['text'], $line['x'], $line['y'], $line['scale'], $line['font'], $line['color']);
        expect($rate)->toBeGreaterThanOrEqual(
            0.72,
            "Teks '{$line['text']}' ({$line['kind']}) tidak tercetak di gambar (ink-match {$rate})"
        );
    }

    $attribution = $layout['attribution'];
    $rate = wmInkMatch(
        $image,
        $attribution['text'],
        $attribution['x'],
        $attribution['y'],
        $attribution['scale'],
        $attribution['font'],
        [224, 224, 224]
    );
    expect($rate)->toBeGreaterThanOrEqual(0.65, "Atribusi OSM tidak tercetak (ink-match {$rate})");
}

function wmAssertMapTiles(GdImage $image, array $layout): void
{
    $map = $layout['map'];
    $samples = [
        '0-0' => [0.08, 0.08],
        '1-0' => [0.92, 0.08],
        '0-1' => [0.08, 0.92],
        '1-1' => [0.92, 0.92],
    ];

    $sampled = [];
    foreach ($samples as $key => [$fx, $fy]) {
        $x = $map['x'] + (int) round($map['size'] * $fx);
        $y = $map['y'] + (int) round($map['size'] * $fy);
        $rgb = imagecolorat($image, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $expected = WM_TILE_COLORS[$key];
        expect(abs($r - $expected[0]))->toBeLessThanOrEqual(45, "Tile {$key} merah tidak sesuai ({$r})");
        expect(abs($g - $expected[1]))->toBeLessThanOrEqual(45, "Tile {$key} hijau tidak sesuai ({$g})");
        expect(abs($b - $expected[2]))->toBeLessThanOrEqual(45, "Tile {$key} biru tidak sesuai ({$b})");
        $sampled[$key] = [$r, $g, $b];
    }

    expect($sampled['0-0'])->not->toEqual($sampled['1-0']);
    expect($sampled['0-0'])->not->toEqual($sampled['0-1']);
    expect($sampled['1-0'])->not->toEqual($sampled['1-1']);
}

function wmCountPinRed(GdImage $image, array $layout): int
{
    $map = $layout['map'];
    $radius = max(6, (int) round($map['size'] * 0.055));
    $x0 = max($map['x'], $map['pin_x'] - 2 * $radius - 4);
    $x1 = min($map['x'] + $map['size'] - 1, $map['pin_x'] + 2 * $radius + 4);
    $y0 = max($map['y'], $map['pin_y'] - (int) round($radius * 4.5) - 4);
    $y1 = min($map['y'] + $map['size'] - 1, $map['pin_y'] + $radius + 4);
    $imageWidth = imagesx($image);
    $imageHeight = imagesy($image);
    $count = 0;
    for ($y = $y0; $y <= $y1; $y++) {
        for ($x = $x0; $x <= $x1; $x++) {
            if ($x < 0 || $x >= $imageWidth || $y < 0 || $y >= $imageHeight) {
                continue;
            }
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            if ($r > 170 && $g < 100 && $b < 100) {
                $count++;
            }
        }
    }

    return $count;
}

function wmAssertTextInsidePanel(array $layout, int $imageWidth, int $imageHeight): void
{
    $panel = $layout['panel'];
    expect($panel['x'])->toBeGreaterThanOrEqual(0);
    expect($panel['y'])->toBeGreaterThanOrEqual(0);
    expect($panel['x'] + $panel['width'])->toBeLessThanOrEqual($imageWidth);
    expect($panel['y'] + $panel['height'])->toBeLessThanOrEqual($imageHeight);

    $right = $panel['x'] + $panel['width'];
    foreach ($layout['lines'] as $line) {
        $width = strlen($line['text']) * imagefontwidth($line['font']) * $line['scale'];
        expect($line['x'] + $width)->toBeLessThanOrEqual($right, "Baris '{$line['text']}' melewati panel");
    }

    $attr = $layout['attribution'];
    $attrWidth = strlen($attr['text']) * imagefontwidth($attr['font']) * $attr['scale'];
    $map = $layout['map'];
    expect($attr['x'])->toBeGreaterThanOrEqual($map['x']);
    expect($attr['x'] + $attrWidth)->toBeLessThanOrEqual($map['x'] + $map['size'] + 1);
}

test('upload /pengawas: foto final ber-watermark peta+pin+alamat+lat/long+WIB dan tampil via route foto', function () {
    Carbon::setTestNow(Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta'));
    $address = 'Jl. Watermark Uji No 12, Kota Serang, Banten';

    $dapur = Dapur::factory()->create([
        'nama' => 'Dapur Uji Watermark',
        'latitude' => -6.1352,
        'longitude' => 106.1570,
        'geofence_radius_m' => 150,
    ]);
    $pengawas = User::factory()->create(['role' => 'pengawas']);
    $pengawas->dapurs()->attach($dapur->id);

    wmFakeHttp($address);

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'selfie_photo' => wmJpegBase64(1280, 960, [210, 200, 190]),
            'latitude' => -6.1352,
            'longitude' => 106.1568,
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
            'hasil' => array_fill(0, 5, HasilIndikator::SesuaiStandar->value),
        ])
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    $laporan = Laporan::latest()->first();
    expect($laporan)->not->toBeNull();
    expect($laporan->address)->toBe($address);
    $this->laporanFoto = $laporan->selfie_photo;

    $bytes = Storage::disk('local')->get($laporan->selfie_photo);
    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    expect(imagesx($img))->toBe(1280);
    expect(imagesy($img))->toBe(960);

    $layout = wmService()->buildLayout(
        1280,
        960,
        (float) $laporan->latitude,
        (float) $laporan->longitude,
        (float) $laporan->gps_accuracy_m,
        (float) $laporan->distance_m,
        $dapur->nama,
        $laporan->address,
        Carbon::now('Asia/Jakarta')
    );

    // Nilai penting ada di teks watermark (bukan hanya HTML).
    expect(wmLineText($layout, 'address'))->toBe($address);
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    expect(wmLineText($layout, 'verification'))->toBe(sprintf(
        'Akurasi %.0f m | Jarak %.0f m',
        $laporan->gps_accuracy_m,
        $laporan->distance_m
    ));
    expect(wmLineText($layout, 'dapur'))->toBe('Dapur: Dapur Uji Watermark');
    expect(wmLineText($layout, 'header'))->toContain('Terverifikasi Server');
    expect($layout['attribution']['text'])->toBe("\xA9 OpenStreetMap contributors");

    // Bukti piksel: peta 2x2 tile, pin merah, panel gelap semi-transparan rounded, semua teks.
    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60, 'Pin lokasi merah tidak tergambar di peta');
    wmAssertAllTextRendered($img, $layout);

    $panel = $layout['panel'];
    $cornerRgb = imagecolorat($img, $panel['x'] + 1, $panel['y'] + 1);
    $cornerBrightness = (($cornerRgb >> 16) & 0xFF) + (($cornerRgb >> 8) & 0xFF) + ($cornerRgb & 0xFF);
    expect($cornerBrightness)->toBeGreaterThan(350, 'Sudut panel seharusnya rounded (masih foto asli)');

    $insideRgb = imagecolorat($img, $panel['x'] + $panel['width'] - 15, $panel['y'] + 6);
    $insideBrightness = (($insideRgb >> 16) & 0xFF) + (($insideRgb >> 8) & 0xFF) + ($insideRgb & 0xFF);
    expect($insideBrightness)->toBeLessThan(300, 'Panel gelap semi-transparan tidak tergambar');

    // Route foto menyajikan bytes final yang sama (burned-in).
    $response = $this->actingAs($pengawas)->get(route('pengawas.laporan.foto', $laporan));
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('image/jpeg');
    expect($response->getContent())->toBe($bytes);

    imagedestroy($img);
});

test('upload /pengawas: Nominatim gagal/kosong tetap tersimpan dengan fallback alamat tidak tersedia', function () {
    $dapur = Dapur::factory()->create([
        'nama' => 'Dapur Fallback Alamat',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $pengawas = User::factory()->create(['role' => 'pengawas']);
    $pengawas->dapurs()->attach($dapur->id);

    wmFakeHttp(null);

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'selfie_photo' => wmJpegBase64(900, 700),
            'latitude' => -6.1352,
            'longitude' => 106.1568,
            'gps_accuracy' => 8,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
            'hasil' => array_fill(0, 5, HasilIndikator::SesuaiStandar->value),
        ])
        ->assertRedirect(route('pengawas.laporan.index'));

    $laporan = Laporan::latest()->first();
    $this->laporanFoto = $laporan->selfie_photo;
    expect($laporan->address)->toBeNull();

    $bytes = Storage::disk('local')->get($laporan->selfie_photo);
    $img = imagecreatefromstring($bytes);
    $layout = wmService()->buildLayout(
        900,
        700,
        (float) $laporan->latitude,
        (float) $laporan->longitude,
        (float) $laporan->gps_accuracy_m,
        (float) $laporan->distance_m,
        $dapur->nama,
        $laporan->address,
        Carbon::parse($laporan->created_at)->setTimezone('Asia/Jakarta')
    );

    expect(wmLineText($layout, 'address'))->toBe('Alamat tidak tersedia');
    expect(wmLineText($layout, 'verification'))->toBe(sprintf(
        'Akurasi %.0f m | Jarak %.0f m',
        $laporan->gps_accuracy_m,
        $laporan->distance_m
    ));
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);
});

test('address null dan string kosong sama-sama memakai fallback Alamat tidak tersedia', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    foreach ([null, '', '   '] as $address) {
        $layout = $service->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur A', $address, $waktu);
        expect(wmLineText($layout, 'address'))->toBe('Alamat tidak tersedia');
    }

    $bytes = $service->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur A',
        null,
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    $layout = $service->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur A', null, $waktu);
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);
});

test('watermark memuat peta+pin dan semua nilai penting pada lebar 1280, 3000x4000, 4000x3000', function (int $width, int $height) {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 03:30:00', 'UTC'); // dikonversi paksa ke WIB oleh service

    $bytes = $service->apply(
        wmJpegBytes($width, $height),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Watermark Uji No 12, Kota Serang, Banten',
        $waktu
    );

    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    expect(imagesx($img))->toBe($width);
    expect(imagesy($img))->toBe($height);

    $layout = $service->buildLayout(
        $width,
        $height,
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Watermark Uji No 12, Kota Serang, Banten',
        $waktu
    );

    expect(wmLineText($layout, 'address'))->toBe('Jl. Watermark Uji No 12, Kota Serang, Banten');
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    expect(wmLineText($layout, 'verification'))->toBe('Akurasi 10 m | Jarak 12 m');
    expect(wmLineText($layout, 'dapur'))->toBe('Dapur: Dapur Uji Watermark');

    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    wmAssertAllTextRendered($img, $layout);
    wmAssertTextInsidePanel($layout, $width, $height);
    imagedestroy($img);
})->with([
    '1280' => [1280, 960],
    'potret 3000x4000' => [3000, 4000],
    'lanskap 4000x3000' => [4000, 3000],
]);

test('alamat 500 char dipotong dengan ... dan tanggal/nama dapur tetap utuh di lebar 1280', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $longAddress = substr(str_repeat('Jl. Watermark Uji Panjang No 123 RT005 RW010 Kelurahan Cipocok Jaya Kecamatan Serang Kota Serang Banten ', 8), 0, 500);

    $bytes = $service->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        $longAddress,
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    $layout = $service->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji Watermark', $longAddress, $waktu);

    $addressLines = wmLinesOfKind($layout, 'address');
    expect(count($addressLines))->toBeGreaterThanOrEqual(2);
    expect(count($addressLines))->toBeLessThanOrEqual(4);
    expect(end($addressLines)['text'])->toEndWith('...');
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    expect(wmLineText($layout, 'verification'))->toBe('Akurasi 10 m | Jarak 12 m');
    expect(wmLineText($layout, 'dapur'))->toBe('Dapur: Dapur Uji Watermark');

    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    wmAssertAllTextRendered($img, $layout);
    wmAssertTextInsidePanel($layout, 1280, 960);
    imagedestroy($img);
});

test('lebar sempit 650px tetap rapi: peta+pin+alamat+lat/long+WIB+verifikasi terbaca', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $longAddress = substr(str_repeat('Jl. Watermark Uji Panjang No 123 RT005 RW010 Kelurahan Cipocok Jaya Kecamatan Serang Kota Serang Banten ', 8), 0, 500);

    $bytes = $service->apply(
        wmJpegBytes(650, 800),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        $longAddress,
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    expect(imagesx($img))->toBe(650);
    expect(imagesy($img))->toBe(800);

    $layout = $service->buildLayout(650, 800, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji Watermark', $longAddress, $waktu);
    expect(count(wmLinesOfKind($layout, 'address')))->toBeLessThanOrEqual(3);
    $narrowAddressLines = wmLinesOfKind($layout, 'address');
    expect(end($narrowAddressLines)['text'])->toEndWith('...');
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    expect(wmLineText($layout, 'verification'))->toBe('Akurasi 10 m | Jarak 12 m');
    expect(wmLineText($layout, 'dapur'))->toBe('Dapur: Dapur Uji Watermark');

    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(20);
    wmAssertAllTextRendered($img, $layout);
    wmAssertTextInsidePanel($layout, 650, 800);
    imagedestroy($img);

    // Alamat pendek di 650px tidak boleh dipotong.
    $shortLayout = $service->buildLayout(650, 800, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji Watermark', 'Jl. Pendek No 1, Serang', $waktu);
    expect(wmLineText($shortLayout, 'address'))->toBe('Jl. Pendek No 1, Serang');
});

test('tile gagal/offline tetap fail-safe: map box fallback + pin + atribusi + teks lengkap', function (string $mode) {
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    if ($mode === 'http500') {
        wmFakeHttp('Jl. Fallback No 1, Serang', 500);
    } else {
        Http::fake(fn () => throw new ConnectionException('offline'));
    }
    $service = wmService();

    $bytes = $service->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Fallback No 1, Serang',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    expect(imagesx($img))->toBe(1280);
    expect(imagesy($img))->toBe(960);

    $layout = $service->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji Watermark', 'Jl. Fallback No 1, Serang', $waktu);

    // Fallback map box terang abu-abu, bukan tile fixture.
    $map = $layout['map'];
    $x = $map['x'] + (int) round($map['size'] * 0.20);
    $y = $map['y'] + (int) round($map['size'] * 0.20);
    $rgb = imagecolorat($img, $x, $y);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = $rgb & 0xFF;
    expect(abs($r - 209))->toBeLessThanOrEqual(45);
    expect(abs($g - 216))->toBeLessThanOrEqual(45);
    expect(abs($b - 224))->toBeLessThanOrEqual(45);

    // Pin tetap digambar di atas map fallback; atribusi & semua teks tetap lengkap.
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    expect($layout['attribution']['text'])->toBe("\xA9 OpenStreetMap contributors");
    expect(wmLineText($layout, 'address'))->toBe('Jl. Fallback No 1, Serang');
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);
})->with(['http 500' => ['http500'], 'koneksi offline' => ['offline']]);

test('tile OSM di-cache di storage dan User-Agent jelas; render kedua tidak fetch ulang', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $photo = wmJpegBytes(1280, 960);

    $first = $service->apply($photo, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Cache', 'Jl. Cache No 1', $waktu);
    $firstRequests = count(Http::recorded());
    expect($firstRequests)->toBe(4, 'Harus fetch 4 tile OSM (2x2) pada render pertama');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'tile.openstreetmap.org/16/')
            && str_contains($request->header('User-Agent')[0] ?? '', 'Genta/');
    });

    $tileFiles = Storage::disk('local')->allFiles((string) config('geotag.osm_tile_cache_path', 'osm-tiles'));
    expect(count($tileFiles))->toBe(4);

    $second = $service->apply($photo, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Cache', 'Jl. Cache No 1', $waktu);
    expect(count(Http::recorded()))->toBe($firstRequests, 'Render kedua tidak boleh fetch tile lagi');
    expect(strlen($second))->toBeGreaterThan(1000);
    expect($first)->not->toBe('');
});

test('sumber tile, atribusi, dan User-Agent dapat diganti via config (self-host tanpa ubah kode)', function () {
    $customUrl = 'https://peta.internal.test/tiles/{z}/{x}/{y}.png';
    $customAttribution = '© Peta Internal Genta';
    $customUserAgent = 'Genta/9.9 (self-host tiles)';
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    config([
        'geotag.osm_tile_url' => $customUrl,
        'geotag.osm_tile_attribution' => $customAttribution,
        'geotag.osm_tile_user_agent' => $customUserAgent,
    ]);

    [$startX, $startY] = wmStartTile(WM_KOORDINAT[0], WM_KOORDINAT[1]);
    $tiles = [];
    foreach (WM_TILE_COLORS as $key => [$r, $g, $b]) {
        $tiles[$key] = wmPngTile($r, $g, $b);
    }

    Http::fake(function ($request) use ($startX, $startY, $tiles) {
        if (! str_contains($request->url(), 'https://peta.internal.test/tiles/')) {
            return Http::response('', 404);
        }
        preg_match('#/(\d+)/(\d+)/(\d+)\.png#', $request->url(), $matches);
        $key = ((int) ($matches[2] ?? 0) - $startX).'-'.((int) ($matches[3] ?? 0) - $startY);
        if (! isset($tiles[$key])) {
            return Http::response('', 404);
        }

        return Http::response($tiles[$key], 200, ['Content-Type' => 'image/png']);
    });

    $service = wmService();
    $bytes = $service->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Selfhost',
        'Jl. Self Host No 1',
        $waktu
    );

    expect(count(Http::recorded()))->toBe(4);
    Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://peta.internal.test/tiles/16/')
        && ($request->header('User-Agent')[0] ?? '') === $customUserAgent);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'tile.openstreetmap.org'));

    $layout = $service->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Selfhost', 'Jl. Self Host No 1', $waktu);
    expect($layout['attribution']['text'])->toBe("\xA9 Peta Internal Genta");
    expect($layout['attribution']['lines'])->toHaveCount(1);

    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);

    $sourceHash = substr(sha1($customUrl), 0, 12);
    $tileFiles = Storage::disk('local')->allFiles((string) config('geotag.osm_tile_cache_path', 'osm-tiles'));
    expect($tileFiles)->toHaveCount(4);
    foreach ($tileFiles as $tileFile) {
        expect($tileFile)->toContain('/'.$sourceHash.'/');
    }
});

test('watermark burned-in menambah waktu wajar (< 2 detik per foto saat tile ter-cache)', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $photo = wmJpegBytes(1280, 960);

    $service->apply($photo, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Perf', 'Jl. Perf No 1', $waktu);

    $start = hrtime(true);
    $service->apply($photo, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Perf', 'Jl. Perf No 1', $waktu);
    $elapsedMs = (hrtime(true) - $start) / 1_000_000;

    // Catat angka aktual untuk laporan; batas longgar di CI lambat (target < 2000ms).
    fwrite(STDERR, sprintf("\n[perf] watermark 1280x960 (tile cached): %.1f ms\n", $elapsedMs));
    expect($elapsedMs)->toBeLessThan(2000);
});
