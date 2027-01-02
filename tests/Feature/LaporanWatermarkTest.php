<?php

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use App\Services\LaporanWatermarkService;
use Carbon\Carbon;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\File;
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

const WM_ATTRIBUTION = "\u{00A9} OpenStreetMap contributors";

beforeEach(function () {
    wmCleanTileCache();
    Carbon::setTestNow();
});

afterEach(function () {
    wmCleanTileCache();
    $this->laporanFoto ??= null;
    if (is_string($this->laporanFoto ?? null)) {
        File::delete(wmPrivatePath($this->laporanFoto));
    }
    Carbon::setTestNow();
});

function wmPrivatePath(string $relative = ''): string
{
    $base = storage_path('app/private');

    return $relative === '' ? $base : $base.'/'.ltrim($relative, '/');
}

function wmCleanTileCache(): void
{
    File::deleteDirectory(wmPrivatePath((string) config('geotag.osm_tile_cache_path', 'osm-tiles')));
}

/** @return array<int, SplFileInfo> */
function wmTileCacheFiles(string $relative = ''): array
{
    $path = wmPrivatePath(trim((string) config('geotag.osm_tile_cache_path', 'osm-tiles').($relative !== '' ? '/'.$relative : ''), '/'));

    return File::isDirectory($path) ? File::allFiles($path) : [];
}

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

function wmPngTile(int $r, int $g, int $b, int $width = 256, int $height = 256): string
{
    $im = imagecreatetruecolor($width, $height);
    $color = imagecolorallocate($im, $r, $g, $b);
    imagefilledrectangle($im, 0, 0, $width - 1, $height - 1, $color);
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

function wmFakeHttp(
    ?string $address = 'Jl. Raya Kasemen No. 12, Kota Serang, Banten',
    int $tileStatus = 200,
    ?callable $onTileRequest = null
): void {
    [$startX, $startY] = wmStartTile(WM_KOORDINAT[0], WM_KOORDINAT[1]);
    $tiles = [];
    foreach (WM_TILE_COLORS as $key => [$r, $g, $b]) {
        $tiles[$key] = wmPngTile($r, $g, $b);
    }

    Http::fake(function ($request, array $options = []) use ($address, $tileStatus, $startX, $startY, $tiles, $onTileRequest) {
        $url = $request->url();
        if (str_contains($url, 'tile.openstreetmap.org')) {
            if ($onTileRequest !== null) {
                $onTileRequest($request, $options);
            }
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

function wmFakeTilesAny(callable $tileResponse): void
{
    Http::fake(function ($request, array $options = []) use ($tileResponse) {
        if (str_contains($request->url(), 'tile.openstreetmap.org')) {
            return $tileResponse($request, $options);
        }

        return Http::response(['display_name' => 'Jl. Uji No 1, Serang'], 200);
    });
}

function wmService(): LaporanWatermarkService
{
    return new LaporanWatermarkService;
}

function wmLongAddress(): string
{
    return substr(str_repeat('Jl. Watermark Uji Panjang No 123 RT005 RW010 Kelurahan Cipocok Jaya Kecamatan Serang Kota Serang Banten ', 8), 0, 500);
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

/**
 * Kecocokan piksel teks TTF terhadap posisi/font/size yang dipakai layout.
 * Referensi dirender ulang dengan imagettftext lalu dibandingkan inti glyph-nya.
 *
 * @return array{total:int, rate:float}
 */
function wmGlyphMatch(
    GdImage $image,
    string $text,
    int $x,
    int $y,
    int $size,
    string $font,
    array $expectedRgb,
    int $tolerance = 100,
    int $inkThreshold = 140
): array {
    if ($text === '') {
        return ['total' => 0, 'rate' => 0.0];
    }
    $bbox = @imagettfbbox($size, 0, $font, $text);
    if ($bbox === false) {
        return ['total' => 0, 'rate' => 0.0];
    }
    $xs = [$bbox[0], $bbox[2], $bbox[4], $bbox[6]];
    $ys = [$bbox[1], $bbox[3], $bbox[5], $bbox[7]];
    $minX = min($xs);
    $maxX = max($xs);
    $minY = min($ys);
    $maxY = max($ys);

    $refWidth = max(1, $maxX - $minX + 3);
    $refHeight = max(1, $maxY - $minY + 3);
    $ref = imagecreatetruecolor($refWidth, $refHeight);
    $black = imagecolorallocate($ref, 0, 0, 0);
    imagefilledrectangle($ref, 0, 0, $refWidth - 1, $refHeight - 1, $black);
    $white = imagecolorallocate($ref, 255, 255, 255);
    @imagettftext($ref, $size, 0, -$minX + 1, -$minY + 1, $white, $font, $text);

    $imageWidth = imagesx($image);
    $imageHeight = imagesy($image);
    $originX = $x + $minX - 1;
    $originY = $y + $minY - 1;
    $total = 0;
    $matched = 0;

    for ($ry = 0; $ry < $refHeight; $ry++) {
        for ($rx = 0; $rx < $refWidth; $rx++) {
            $refRgb = imagecolorat($ref, $rx, $ry);
            $refR = ($refRgb >> 16) & 0xFF;
            if ($refR < $inkThreshold) {
                continue;
            }
            $total++;
            $px = $originX + $rx;
            $py = $originY + $ry;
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

    return ['total' => $total, 'rate' => $total > 0 ? $matched / $total : 0.0];
}

function wmAssertAllTextRendered(GdImage $image, array $layout): void
{
    foreach ($layout['lines'] as $line) {
        $result = wmGlyphMatch(
            $image,
            $line['text'],
            $line['x'],
            $line['y'],
            $line['size'],
            $line['font'],
            $line['color']
        );
        expect($result['total'])->toBeGreaterThan(0, "Teks '{$line['text']}' tidak punya piksel glyph");
        expect($result['rate'])->toBeGreaterThanOrEqual(
            0.72,
            "Teks '{$line['text']}' ({$line['kind']}) tidak tercetak dengan benar (ink-match {$result['rate']})"
        );
    }

    $attribution = $layout['attribution'];
    foreach ($attribution['lines'] as $attrLine) {
        $result = wmGlyphMatch(
            $image,
            $attrLine['text'],
            $attrLine['x'],
            $attrLine['y'],
            $attrLine['size'],
            $attrLine['font'],
            $attribution['color']
        );
        expect($result['total'])->toBeGreaterThan(0, "Atribusi '{$attrLine['text']}' tidak punya piksel glyph");
        expect($result['rate'])->toBeGreaterThanOrEqual(
            0.72,
            "Atribusi OSM '{$attrLine['text']}' tidak tercetak dengan benar (ink-match {$result['rate']})"
        );
    }
}

function wmAssertMapTiles(GdImage $image, array $layout): void
{
    $map = $layout['map'];
    $samples = [
        '0-0' => [0.08, 0.08],
        '1-0' => [0.92, 0.08],
        '0-1' => [0.08, 0.92],
        '1-1' => [0.92, 0.94],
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

function wmAssertFallbackMap(GdImage $image, array $layout): void
{
    $map = $layout['map'];
    $x = $map['x'] + (int) round($map['size'] * 0.20);
    $y = $map['y'] + (int) round($map['size'] * 0.20);
    $rgb = imagecolorat($image, $x, $y);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = $rgb & 0xFF;
    expect(abs($r - 209))->toBeLessThanOrEqual(45);
    expect(abs($g - 216))->toBeLessThanOrEqual(45);
    expect(abs($b - 224))->toBeLessThanOrEqual(45);
}

function wmFallbackLabelInk(GdImage $image, array $layout): int
{
    $map = $layout['map'];
    $inset = max(3, (int) round($map['size'] * 0.05));
    $count = 0;
    for ($y = $map['y'] + $inset; $y < $map['y'] + $map['size'] - $inset; $y++) {
        for ($x = $map['x'] + $inset; $x < $map['x'] + $map['size'] - $inset; $x++) {
            $c = imagecolorat($image, $x, $y);
            $r = ($c >> 16) & 0xFF;
            $g = ($c >> 8) & 0xFF;
            $b = $c & 0xFF;
            if (abs($r - 55) <= 45 && abs($g - 65) <= 45 && abs($b - 81) <= 45) {
                $count++;
            }
        }
    }

    return $count;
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

/**
 * @return array{left:int,right:int,top:int,bottom:int}
 */
function wmLineBox(array $line): array
{
    $bbox = imagettfbbox($line['size'], 0, $line['font'], $line['text']);
    expect($bbox)->not->toBeFalse();
    $xs = [$bbox[0], $bbox[2], $bbox[4], $bbox[6]];
    $ys = [$bbox[1], $bbox[3], $bbox[5], $bbox[7]];

    return [
        'left' => $line['x'] + min($xs),
        'right' => $line['x'] + max($xs),
        'top' => $line['y'] + min($ys),
        'bottom' => $line['y'] + max($ys),
    ];
}

/**
 * @return array<int, array{left:int,right:int,top:int,bottom:int,kind:string}>
 */
function wmAllTextBoxes(array $layout): array
{
    $boxes = [];
    foreach ($layout['lines'] as $line) {
        $boxes[] = wmLineBox($line) + ['kind' => $line['kind']];
    }
    foreach ($layout['attribution']['lines'] as $line) {
        $boxes[] = wmLineBox($line) + ['kind' => 'attribution'];
    }

    return $boxes;
}

function wmAssertTextInsidePanel(array $layout, int $imageWidth, int $imageHeight): void
{
    $panel = $layout['panel'];
    expect($panel['x'])->toBeGreaterThanOrEqual(0);
    expect($panel['y'])->toBeGreaterThanOrEqual(0);
    expect($panel['x'] + $panel['width'])->toBeLessThanOrEqual($imageWidth);
    expect($panel['y'] + $panel['height'])->toBeLessThanOrEqual($imageHeight);

    $padding = max(6, (int) round($imageWidth * 0.0095));
    $map = $layout['map'];
    expect($map['x'])->toBeGreaterThanOrEqual($panel['x'] + $padding);
    expect($map['x'] + $map['size'])->toBeLessThanOrEqual($panel['x'] + $panel['width'] - $padding);
    expect($map['y'])->toBeGreaterThanOrEqual($panel['y']);
    expect($map['y'] + $map['size'])->toBeLessThanOrEqual($panel['y'] + $panel['height']);

    foreach (wmAllTextBoxes($layout) as $box) {
        expect($box['left'])->toBeGreaterThanOrEqual($panel['x'] + $padding - 1, "{$box['kind']} keluar kiri panel");
        expect($box['right'])->toBeLessThanOrEqual($panel['x'] + $panel['width'] - $padding + 1, "{$box['kind']} keluar kanan panel");
        expect($box['top'])->toBeGreaterThanOrEqual($panel['y'], "{$box['kind']} keluar atas panel");
        expect($box['bottom'])->toBeLessThanOrEqual($panel['y'] + $panel['height'], "{$box['kind']} keluar bawah panel");
    }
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
    expect($laporan->selfie_photo)->toEndWith('.webp');
    $this->laporanFoto = $laporan->selfie_photo;

    $bytes = Storage::disk('local')->get($laporan->selfie_photo);
    // Foto baru tersimpan sebagai WebP (magic bytes RIFF....WEBP).
    expect(substr($bytes, 0, 4))->toBe('RIFF');
    expect(substr($bytes, 8, 4))->toBe('WEBP');
    expect((getimagesizefromstring($bytes))[2] ?? null)->toBe(IMAGETYPE_WEBP);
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
    expect($layout['attribution']['text'])->toBe(WM_ATTRIBUTION);

    // Bukti piksel: peta 2x2 tile, pin merah, panel gelap semi-transparan rounded, semua teks TTF.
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

    // User-Agent jelas dan valid untuk Nominatim + tile OSM (bukan email palsu).
    Http::assertSent(fn ($request) => str_contains($request->url(), 'nominatim.openstreetmap.org')
        && str_contains($request->header('User-Agent')[0] ?? '', 'sistem-genta/1.0')
        && ! str_contains($request->header('User-Agent')[0] ?? '', 'example.com'));
    Http::assertSent(fn ($request) => str_contains($request->url(), 'tile.openstreetmap.org/16/')
        && str_contains($request->header('User-Agent')[0] ?? '', 'sistem-genta/1.0')
        && ! str_contains($request->header('User-Agent')[0] ?? '', 'example.com'));

    // Route foto menyajikan bytes final yang sama (burned-in) sebagai WebP.
    $response = $this->actingAs($pengawas)->get(route('pengawas.laporan.foto', $laporan));
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('image/webp');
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

test('watermark memuat peta+pin dan semua nilai penting pada lebar 1280, 650, 3000x4000, 4000x3000', function (int $width, int $height) {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 03:30:00', 'UTC'); // dikonversi paksa ke WIB oleh service
    $address = 'Jl. Watermark Uji No 12, Kota Serang, Banten';

    $bytes = $service->apply(
        wmJpegBytes($width, $height),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        $address,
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
        $address,
        $waktu
    );

    expect(wmLineText($layout, 'address'))->toBe($address);
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    expect(wmLineText($layout, 'verification'))->toBe('Akurasi 10 m | Jarak 12 m');
    expect(wmLineText($layout, 'dapur'))->toBe('Dapur: Dapur Uji Watermark');
    expect($layout['attribution']['text'])->toBe(WM_ATTRIBUTION);

    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan($layout['map']['size'] < 120 ? 15 : 60);
    wmAssertAllTextRendered($img, $layout);
    wmAssertTextInsidePanel($layout, $width, $height);
    imagedestroy($img);
})->with([
    '1280' => [1280, 960],
    '650' => [650, 800],
    'potret 3000x4000' => [3000, 4000],
    'lanskap 4000x3000' => [4000, 3000],
]);

test('proporsi panel, padding simetris, tanpa dead space dan tanpa clipping di semua ukuran', function (
    int $width,
    int $height,
    string $addressKind,
    float $minRatio,
    float $maxRatio
) {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $longAddress = wmLongAddress();
    $shortAddress = 'Jl. Raya Kasemen No. 12, Kota Serang, Banten';
    $address = $addressKind === 'long' ? $longAddress : $shortAddress;

    $layout = $service->buildLayout(
        $width,
        $height,
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        $address,
        $waktu
    );

    $panel = $layout['panel'];
    $ratio = $panel['height'] / $height;
    expect($ratio)->toBeGreaterThanOrEqual($minRatio)
        ->toBeLessThanOrEqual($maxRatio);

    // Margin kiri/kanan simetris dan panel tidak keluar foto.
    expect($panel['x'])->toBe($width - ($panel['x'] + $panel['width']));
    expect($height - ($panel['y'] + $panel['height']))->toBe($panel['x']);

    $padding = max(6, (int) round($width * 0.0095));
    expect($layout['map']['x'] - $panel['x'])->toBe($padding);

    wmAssertTextInsidePanel($layout, $width, $height);

    $addressLines = wmLinesOfKind($layout, 'address');
    if ($addressKind === 'long') {
        expect(count($addressLines))->toBeGreaterThanOrEqual(2);
        expect(count($addressLines))->toBeLessThanOrEqual(3);
        expect(end($addressLines)['text'])->toEndWith('...');
    } else {
        expect(wmLineText($layout, 'address'))->toBe($shortAddress);
    }

    // Tanpa dead space: konten atas & bawah menempel padding (toleransi glyph/font).
    $boxes = wmAllTextBoxes($layout);
    $map = $layout['map'];
    $top = min(array_merge([$map['y']], array_column($boxes, 'top')));
    $bottom = max(array_merge([$map['y'] + $map['size']], array_column($boxes, 'bottom')));
    $topGap = $top - $panel['y'];
    $bottomGap = $panel['y'] + $panel['height'] - $bottom;
    $bodySize = wmLinesOfKind($layout, 'coords')[0]['size'];
    $attrSize = $layout['attribution']['size'];

    expect($topGap)->toBeGreaterThanOrEqual($padding - 1);
    expect($topGap)->toBeLessThanOrEqual($padding + max(6, (int) round($bodySize * 0.45)));
    expect($bottomGap)->toBeGreaterThanOrEqual(max(0, $padding - max(4, (int) ceil($attrSize * 0.3))));
    expect($bottomGap)->toBeLessThanOrEqual($padding + 2);
})->with([
    '1280x960 normal' => [1280, 960, 'short', 0.20, 0.26],
    '650x500 normal' => [650, 500, 'short', 0.20, 0.26],
    '650x800 normal' => [650, 800, 'short', 0.10, 0.26],
    '1280x960 alamat panjang' => [1280, 960, 'long', 0.20, 0.35],
    '650x500 alamat panjang' => [650, 500, 'long', 0.20, 0.35],
    '3000x4000 normal' => [3000, 4000, 'short', 0.10, 0.26],
    '4000x3000 normal' => [4000, 3000, 'short', 0.20, 0.26],
]);

test('alamat 500 char dipotong dengan ... dan semua segmen tetap utuh terbaca di 1280 & 650', function (int $width, int $height) {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $longAddress = wmLongAddress();

    $bytes = $service->apply(
        wmJpegBytes($width, $height),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        $longAddress,
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    expect(imagesx($img))->toBe($width);
    expect(imagesy($img))->toBe($height);

    $layout = $service->buildLayout($width, $height, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji Watermark', $longAddress, $waktu);

    $addressLines = wmLinesOfKind($layout, 'address');
    expect(count($addressLines))->toBeGreaterThanOrEqual(2);
    expect(count($addressLines))->toBeLessThanOrEqual(3);
    expect(end($addressLines)['text'])->toEndWith('...');
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    expect(wmLineText($layout, 'verification'))->toBe('Akurasi 10 m | Jarak 12 m');
    expect(wmLineText($layout, 'dapur'))->toBe('Dapur: Dapur Uji Watermark');

    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan($layout['map']['size'] < 120 ? 15 : 60);
    wmAssertAllTextRendered($img, $layout);
    wmAssertTextInsidePanel($layout, $width, $height);
    imagedestroy($img);
})->with([
    '1280x960' => [1280, 960],
    '650x500' => [650, 500],
]);

test('tipografi konsisten: alamat lebih besar/semibold, header tidak dominan, atribusi proporsional', function () {
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $layout = $service->buildLayout(
        1280,
        960,
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Raya Kasemen No. 12, Kota Serang, Banten',
        $waktu
    );

    $header = wmLinesOfKind($layout, 'header')[0];
    $address = wmLinesOfKind($layout, 'address')[0];
    $coords = wmLinesOfKind($layout, 'coords')[0];
    $datetime = wmLinesOfKind($layout, 'datetime')[0];
    $verification = wmLinesOfKind($layout, 'verification')[0];
    $dapur = wmLinesOfKind($layout, 'dapur')[0];

    // Semua segmen ada dan memakai font Inter yang dibundel (OFL).
    $kinds = array_column($layout['lines'], 'kind');
    expect($kinds)->toContain('header', 'address', 'coords', 'datetime', 'verification', 'dapur');
    expect(File::exists(resource_path('fonts/Inter-Regular.ttf')))->toBeTrue();
    expect(File::exists(resource_path('fonts/Inter-SemiBold.ttf')))->toBeTrue();
    expect(File::get(resource_path('fonts/Inter-LICENSE.txt')))->toContain('SIL OPEN FONT LICENSE');

    foreach (array_merge($layout['lines'], $layout['attribution']['lines']) as $line) {
        expect(File::exists($line['font']))->toBeTrue();
        expect(basename($line['font']))->toBeIn(['Inter-Regular.ttf', 'Inter-SemiBold.ttf']);
    }

    // Hierarki: alamat lebih besar + bold; secondary seragam; header lebih redup/kecil.
    expect($address['font'])->toEndWith('Inter-SemiBold.ttf');
    expect($address['bold'])->toBeTrue();
    expect($address['size'])->toBeGreaterThan($coords['size']);
    expect($address['color'])->toBe([255, 255, 255]);
    foreach ([$coords, $datetime, $verification, $dapur] as $line) {
        expect($line['font'])->toEndWith('Inter-Regular.ttf');
        expect($line['size'])->toBe($coords['size']);
        expect($line['color'])->toBe($coords['color']);
    }
    expect($header['size'])->toBeLessThan($coords['size']);
    expect($header['color'])->not->toBe([255, 213, 79]);
    expect($header['size'])->toBeLessThanOrEqual((int) round($coords['size'] * 0.8));

    // Atribusi >= 55% ukuran body (glyph height target) dan memakai TTF.
    expect($layout['attribution']['font'])->toBe('Inter-Regular');
    expect($layout['attribution']['size'])->toBeGreaterThanOrEqual((int) round($coords['size'] * 0.55));
    foreach ($layout['attribution']['lines'] as $line) {
        expect($line['font'])->toEndWith('Inter-Regular.ttf');
        expect($line['size'])->toBe($layout['attribution']['size']);
    }

    // Di semua lebar, ukuran atribusi proporsional terhadap body text (>=55%).
    foreach ([[650, 500], [1280, 960], [3000, 4000], [4000, 3000]] as [$width, $height]) {
        $l = $service->buildLayout($width, $height, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);
        $bodySize = wmLinesOfKind($l, 'coords')[0]['size'];
        expect($l['attribution']['size'])->toBeGreaterThanOrEqual((int) round($bodySize * 0.55));
        expect($l['attribution']['size'])->toBeGreaterThanOrEqual(10);
    }
});

test('glyph atribusi benar: © OpenStreetMap contributors (TTF), bukan Š/S', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $layout = $service->buildLayout(
        1280,
        960,
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Raya Kasemen No. 12, Kota Serang, Banten',
        $waktu
    );

    $attribution = $layout['attribution'];
    expect($attribution['text'])->toBe(WM_ATTRIBUTION);
    expect($attribution['text'])->not->toContain("\u{0160}");
    expect($attribution['lines'])->toHaveCount(1);
    $line = $attribution['lines'][0];
    expect($line['text'])->toStartWith("\u{00A9} ");
    expect($line['text'])->not->toContain("\u{0160}");

    $bytes = $service->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Raya Kasemen No. 12, Kota Serang, Banten',
        $waktu
    );
    $img = imagecreatefromstring($bytes);

    $correct = wmGlyphMatch($img, $line['text'], $line['x'], $line['y'], $line['size'], $line['font'], $attribution['color']);
    $wrongSharpS = wmGlyphMatch($img, str_replace("\u{00A9}", "\u{0160}", $line['text']), $line['x'], $line['y'], $line['size'], $line['font'], $attribution['color']);
    $wrongS = wmGlyphMatch($img, str_replace("\u{00A9}", 'S', $line['text']), $line['x'], $line['y'], $line['size'], $line['font'], $attribution['color']);

    expect($correct['total'])->toBeGreaterThan(100);
    expect($correct['rate'])->toBeGreaterThanOrEqual(0.80, "Glyph © tidak tercetak benar ({$correct['rate']})");
    expect($wrongSharpS['rate'])->toBeLessThanOrEqual(0.55, "Glyph Š tidak boleh cocok dengan hasil render ({$wrongSharpS['rate']})");
    expect($wrongS['rate'])->toBeLessThanOrEqual(0.55, "Glyph S tidak boleh cocok dengan hasil render ({$wrongS['rate']})");
    imagedestroy($img);
});

test('atribusi kustom panjang dibungkus rapi tanpa overflow/clipping', function () {
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    config([
        'geotag.osm_tile_attribution' => str_repeat("\u{00A9} Peta Internal Genta - Sumber Data Terbuka ", 8),
    ]);
    wmFakeHttp();

    $service = wmService();
    $layout = $service->buildLayout(
        650,
        500,
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Raya Kasemen No. 12, Kota Serang, Banten',
        $waktu
    );

    $attribution = $layout['attribution'];
    expect(count($attribution['lines']))->toBeGreaterThanOrEqual(2);
    expect(count($attribution['lines']))->toBeLessThanOrEqual(5);

    $panel = $layout['panel'];
    $padding = max(6, (int) round(650 * 0.0095));
    foreach ($attribution['lines'] as $line) {
        $box = wmLineBox($line);
        expect($box['left'])->toBeGreaterThanOrEqual($panel['x'] + $padding - 1);
        expect($box['right'])->toBeLessThanOrEqual($panel['x'] + $panel['width'] - $padding + 1);
        expect($box['top'])->toBeGreaterThanOrEqual($panel['y']);
        expect($box['bottom'])->toBeLessThanOrEqual($panel['y'] + $panel['height']);
    }
    wmAssertTextInsidePanel($layout, 650, 500);

    $bytes = $service->apply(
        wmJpegBytes(650, 500),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji Watermark',
        'Jl. Raya Kasemen No. 12, Kota Serang, Banten',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);
});

test('tile gagal/offline tetap fail-safe: map box fallback + label proporsional + pin + atribusi + teks lengkap', function (string $mode) {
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

    wmAssertFallbackMap($img, $layout);
    expect(wmFallbackLabelInk($img, $layout))->toBeGreaterThan(100, 'Label Peta tidak tersedia tidak tergambar');
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    expect($layout['attribution']['text'])->toBe(WM_ATTRIBUTION);
    expect(wmLineText($layout, 'address'))->toBe('Jl. Fallback No 1, Serang');
    expect(wmLineText($layout, 'coords'))->toBe('Lat -6.135200 Long 106.156800');
    expect(wmLineText($layout, 'datetime'))->toBe('Sabtu, 02 Jan 2027 10:30 WIB');
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);
})->with(['http 500' => ['http500'], 'koneksi offline' => ['offline']]);

test('ukuran label fallback Peta tidak tersedia mengikuti mapSize', function () {
    $service = wmService();
    $sizes = [72, 91, 179, 420, 560];
    $labels = array_map(fn (int $mapSize): int => $service->fallbackLabelFontSize($mapSize), $sizes);

    expect($labels[0])->toBeGreaterThanOrEqual(10);
    for ($i = 1; $i < count($labels); $i++) {
        expect($labels[$i])->toBeGreaterThanOrEqual($labels[$i - 1]);
    }
    expect($labels[3])->toBeGreaterThan($labels[1]);
    expect($labels[4])->toBeGreaterThan($labels[2]);
    foreach ($sizes as $index => $mapSize) {
        expect($labels[$index])->toBe((int) max(10, (int) round($mapSize * 0.072)));
    }

    // Bukti piksel: label di map 3000x4000 jauh lebih besar dibanding 650x500.
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    Http::fake(fn () => Http::response('', 500));
    $smallBytes = $service->apply(wmJpegBytes(650, 500), WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1', $waktu);
    $smallLayout = $service->buildLayout(650, 500, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1', $waktu);
    $smallImg = imagecreatefromstring($smallBytes);
    $smallInk = wmFallbackLabelInk($smallImg, $smallLayout);
    imagedestroy($smallImg);

    Http::fake(fn () => Http::response('', 500));
    $largeBytes = $service->apply(wmJpegBytes(3000, 4000), WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1', $waktu);
    $largeLayout = $service->buildLayout(3000, 4000, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1', $waktu);
    $largeImg = imagecreatefromstring($largeBytes);
    $largeInk = wmFallbackLabelInk($largeImg, $largeLayout);
    imagedestroy($largeImg);

    expect($smallInk)->toBeGreaterThan(50);
    expect($largeInk)->toBeGreaterThan($smallInk * 4, "Label fallback besar harus proporsional ({$smallInk} vs {$largeInk})");
    expect($largeLayout['map']['size'])->toBeGreaterThan($smallLayout['map']['size']);
});

test('tile OSM di-cache di storage dan User-Agent default jelas; render kedua tidak fetch ulang', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $photo = wmJpegBytes(1280, 960);

    $first = $service->apply($photo, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Cache', 'Jl. Cache No 1', $waktu);
    $firstRequests = count(Http::recorded());
    expect($firstRequests)->toBe(4, 'Harus fetch 4 tile OSM (2x2) pada render pertama');

    Http::assertSent(function ($request) {
        $ua = $request->header('User-Agent')[0] ?? '';

        return str_contains($request->url(), 'tile.openstreetmap.org/16/')
            && str_contains($ua, 'sistem-genta/1.0')
            && ! str_contains($ua, 'example.com');
    });

    $sourceHash = substr(sha1('https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 0, 12);
    $tileFiles = wmTileCacheFiles();
    expect($tileFiles)->toHaveCount(4);
    foreach ($tileFiles as $tileFile) {
        expect(str_replace('\\', '/', $tileFile->getPathname()))->toContain('/'.$sourceHash.'/');
    }

    $second = $service->apply($photo, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Cache', 'Jl. Cache No 1', $waktu);
    expect(count(Http::recorded()))->toBe($firstRequests, 'Render kedua tidak boleh fetch tile lagi');
    expect(strlen($second))->toBeGreaterThan(1000);
    expect($first)->not->toBe('');
});

test('sumber tile, atribusi, dan User-Agent dapat diganti via config (self-host tanpa ubah kode)', function () {
    $customUrl = 'https://peta.internal.test/tiles/{z}/{x}/{y}.png';
    $customAttribution = "\u{00A9} Peta Internal Genta";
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
    expect($layout['attribution']['text'])->toBe($customAttribution);
    expect($layout['attribution']['lines'])->toHaveCount(1);

    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    wmAssertMapTiles($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    wmAssertAllTextRendered($img, $layout);
    imagedestroy($img);

    $sourceHash = substr(sha1($customUrl), 0, 12);
    $tileFiles = wmTileCacheFiles();
    expect($tileFiles)->toHaveCount(4);
    foreach ($tileFiles as $tileFile) {
        expect(str_replace('\\', '/', $tileFile->getPathname()))->toContain('/'.$sourceHash.'/');
    }
});

test('User-Agent default tile dan Nominatim valid (bukan admin@example.com)', function () {
    $tileUa = (string) config('geotag.osm_tile_user_agent');
    $nominatimUa = (string) config('geotag.nominatim_user_agent');

    expect($tileUa)->toContain('sistem-genta/1.0')->not->toContain('example.com');
    expect($nominatimUa)->toContain('sistem-genta/1.0')->not->toContain('example.com');
    expect(config('geotag.osm_tile_attribution'))->toBe(WM_ATTRIBUTION);
});

test('tile respons > 512KB ditolak (Content-Length maupun body) dan fallback ke peta statis', function (string $mode) {
    $png = wmPngTile(20, 120, 200);
    if ($mode === 'content-length') {
        wmFakeTilesAny(fn () => Http::response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Length' => (string) (513 * 1024),
        ]));
    } else {
        $oversized = $png.str_repeat('A', 513 * 1024);
        expect(strlen($oversized))->toBeGreaterThan(512 * 1024);
        wmFakeTilesAny(fn () => Http::response($oversized, 200, ['Content-Type' => 'image/png']));
    }
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    $bytes = wmService()->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji',
        'Jl. Uji No 1, Serang',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    $layout = wmService()->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);

    wmAssertFallbackMap($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    Http::assertSentCount(4);
    expect(wmTileCacheFiles())->toBeEmpty();
    imagedestroy($img);
})->with([
    'Content-Length > 512KB' => ['content-length'],
    'body > 512KB' => ['body'],
]);

test('tile respons dengan dimensi > 512x512 ditolak dan fallback', function (int $tileWidth, int $tileHeight) {
    $png = wmPngTile(20, 120, 200, $tileWidth, $tileHeight);
    wmFakeTilesAny(fn () => Http::response($png, 200, ['Content-Type' => 'image/png']));
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    $bytes = wmService()->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji',
        'Jl. Uji No 1, Serang',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    $layout = wmService()->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);

    wmAssertFallbackMap($img, $layout);
    expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
    Http::assertSentCount(4);
    expect(wmTileCacheFiles())->toBeEmpty();
    imagedestroy($img);
})->with([
    'lebar 600' => [600, 300],
    'tinggi 600' => [300, 600],
]);

test('URL tile tidak valid atau placeholder tidak lengkap: fallback tanpa request jaringan', function (string $invalidUrl) {
    config(['geotag.osm_tile_url' => $invalidUrl]);
    Http::fake();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    $bytes = wmService()->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji',
        'Jl. Uji No 1, Serang',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    expect($img)->not->toBeFalse();
    $layout = wmService()->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);

    wmAssertFallbackMap($img, $layout);
    Http::assertNothingSent();
    expect(wmTileCacheFiles())->toBeEmpty();
    imagedestroy($img);
})->with([
    'skema ftp' => ['ftp://tiles.internal.test/{z}/{x}/{y}.png'],
    'skema file' => ['file:///tmp/{z}/{x}/{y}.png'],
    'tanpa skema' => ['//tiles.internal.test/{z}/{x}/{y}.png'],
    'tanpa placeholder' => ['https://tiles.internal.test/all-tiles.png'],
    'placeholder tidak lengkap' => ['https://tiles.internal.test/{z}/{x}.png'],
]);

test('redirect tile tidak diikuti, fallback ke peta statis', function () {
    $captured = [];
    wmFakeTilesAny(function ($request, array $options) use (&$captured) {
        $captured[] = $options;

        return Http::response('', 302, ['Location' => 'https://evil.example/redirected.png']);
    });
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    $bytes = wmService()->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji',
        'Jl. Uji No 1, Serang',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    $layout = wmService()->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);

    expect($captured)->toHaveCount(4);
    foreach ($captured as $options) {
        expect($options)->toHaveKey('allow_redirects');
        expect($options['allow_redirects'])->toBeFalse();
    }
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'evil.example'));
    Http::assertSentCount(4);
    wmAssertFallbackMap($img, $layout);
    imagedestroy($img);
});

test('timeout fetch tile di-clamp antara 1 dan 10 detik', function (int $configured, int $expected) {
    config(['geotag.osm_tile_timeout' => $configured]);
    $timeouts = [];
    wmFakeTilesAny(function ($request, array $options) use (&$timeouts) {
        $timeouts[] = $options['timeout'] ?? null;

        return Http::response(wmPngTile(40, 120, 200), 200, ['Content-Type' => 'image/png']);
    });
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    wmService()->apply(
        wmJpegBytes(640, 480),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji',
        'Jl. Uji No 1, Serang',
        $waktu
    );

    expect($timeouts)->toHaveCount(4);
    foreach ($timeouts as $timeout) {
        expect((int) $timeout)->toBe($expected);
        expect((int) $timeout)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(10);
    }
})->with([
    'nol' => [0, 1],
    'negatif' => [-5, 1],
    'terlalu besar' => [999, 10],
    'normal' => [4, 4],
]);

test('kegagalan cache Storage tidak menggagalkan watermark (no 500)', function (string $mode) {
    wmFakeHttp();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    try {
        if ($mode === 'disk throws') {
            Storage::shouldReceive('disk')->andThrow(new RuntimeException('disk storage mati'));
        } else {
            $fs = Mockery::mock(Filesystem::class);
            $fs->shouldReceive('exists')->andThrow(new RuntimeException('read fail'))->zeroOrMoreTimes();
            $fs->shouldReceive('get')->andThrow(new RuntimeException('read fail'))->zeroOrMoreTimes();
            $fs->shouldReceive('put')->andThrow(new RuntimeException('write fail'))->zeroOrMoreTimes();
            $fs->shouldReceive('allFiles')->andThrow(new RuntimeException('list fail'))->zeroOrMoreTimes();
            $fs->shouldReceive('lastModified')->andThrow(new RuntimeException('mtime fail'))->zeroOrMoreTimes();
            $fs->shouldReceive('delete')->andThrow(new RuntimeException('delete fail'))->zeroOrMoreTimes();
            Storage::shouldReceive('disk')->with('local')->never();
            Storage::shouldReceive('disk')->andReturn($fs);
        }

        $bytes = wmService()->apply(
            wmJpegBytes(1280, 960),
            WM_KOORDINAT[0],
            WM_KOORDINAT[1],
            10,
            12,
            'Dapur Uji',
            'Jl. Uji No 1, Serang',
            $waktu
        );

        expect($bytes)->toBeString()->not->toBe('');
        $img = imagecreatefromstring($bytes);
        expect($img)->not->toBeFalse();
        expect(imagesx($img))->toBe(1280);
        expect(imagesy($img))->toBe(960);

        $layout = wmService()->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);
        wmAssertMapTiles($img, $layout);
        expect(wmCountPinRed($img, $layout))->toBeGreaterThan(60);
        wmAssertAllTextRendered($img, $layout);
        imagedestroy($img);
    } finally {
        app()->forgetInstance('filesystem');
        Facade::clearResolvedInstance('filesystem');
    }
})->with([
    'Storage::disk melempar' => ['disk throws'],
    'operasi cache melempar' => ['operations throw'],
]);

test('cache tile di-prune sesuai batas osm_tile_cache_max_files', function () {
    config(['geotag.osm_tile_cache_max_files' => 4]);
    wmFakeHttp();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');
    $sourceHash = substr(sha1('https://tile.openstreetmap.org/{z}/{x}/{y}.png'), 0, 12);
    $cacheBase = trim((string) config('geotag.osm_tile_cache_path', 'osm-tiles'), '/').'/'.$sourceHash;

    $staleDir = wmPrivatePath($cacheBase.'/16/999');
    File::ensureDirectoryExists($staleDir);
    $staleFiles = [];
    for ($i = 0; $i < 6; $i++) {
        $path = $staleDir."/stale-{$i}.png";
        file_put_contents($path, 'stale');
        touch($path, time() - 3600 - $i * 60);
        $staleFiles[] = $path;
    }

    $bytes = wmService()->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur Uji',
        'Jl. Uji No 1, Serang',
        $waktu
    );
    $img = imagecreatefromstring($bytes);
    $layout = wmService()->buildLayout(1280, 960, WM_KOORDINAT[0], WM_KOORDINAT[1], 10, 12, 'Dapur Uji', 'Jl. Uji No 1, Serang', $waktu);
    wmAssertMapTiles($img, $layout);
    imagedestroy($img);

    $remaining = wmTileCacheFiles($sourceHash);
    expect($remaining)->toHaveCount(4);
    foreach ($staleFiles as $staleFile) {
        expect(File::exists($staleFile))->toBeFalse('File cache lama harus ter-evict');
    }
});

test('kuota harian habis atau dapur duplikat: upload ditolak tanpa fetch tile OSM', function (string $scenario) {
    $pengawas = User::factory()->create(['role' => 'pengawas']);
    $dapurs = Dapur::factory()->count(6)->create([
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $pengawas->dapurs()->attach($dapurs->pluck('id'));

    $reported = $scenario === 'max5' ? $dapurs->take(5) : $dapurs->take(1);
    foreach ($reported as $dapur) {
        Laporan::factory()->create([
            'dapur_id' => $dapur->id,
            'created_by' => $pengawas->id,
            'updated_by' => $pengawas->id,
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
    $target = $scenario === 'max5' ? $dapurs->last() : $dapurs->first();

    Http::fake(function ($request) {
        if (str_contains($request->url(), 'nominatim.openstreetmap.org')) {
            return Http::response(['display_name' => 'Jl. Uji No 1, Serang'], 200);
        }

        return Http::response('', 500);
    });

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->from(route('pengawas.laporan.index'))
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $target->id,
            'selfie_photo' => wmJpegBase64(650, 500),
            'latitude' => -6.1352,
            'longitude' => 106.1568,
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
            'hasil' => array_fill(0, 5, HasilIndikator::SesuaiStandar->value),
        ])
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas(
            'status',
            $scenario === 'max5'
                ? 'Maksimal 5 dapur per hari per pengawas.'
                : 'Dapur ini sudah dilaporkan hari ini.'
        );

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'tile.openstreetmap.org'));
    expect(wmTileCacheFiles())->toBeEmpty();
})->with([
    'maksimal 5 dapur' => ['max5'],
    'dapur sudah dilaporkan' => ['duplicate'],
]);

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

test('output akhir layanan adalah WebP q82 (magic bytes RIFF....WEBP / IMAGETYPE_WEBP)', function () {
    wmFakeHttp();
    $service = wmService();
    $waktu = Carbon::parse('2027-01-02 10:30:00', 'Asia/Jakarta');

    $bytes = $service->apply(
        wmJpegBytes(1280, 960),
        WM_KOORDINAT[0],
        WM_KOORDINAT[1],
        10,
        12,
        'Dapur WebP',
        'Jl. WebP No 1',
        $waktu
    );

    expect(substr($bytes, 0, 4))->toBe('RIFF');
    expect(substr($bytes, 8, 4))->toBe('WEBP');
    expect((getimagesizefromstring($bytes))[2] ?? null)->toBe(IMAGETYPE_WEBP);
    expect(strlen($bytes))->toBeGreaterThan(1000);
});

function wmPostLaporan($test, $pengawas, $dapur, float $latitude, float $longitude, array $rgb = [18, 22, 30])
{
    return $test->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $dapur->id,
            'selfie_photo' => wmJpegBase64(650, 500, $rgb),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'gps_accuracy' => 10,
            'gps_captured_at' => Carbon::now()->toISOString(),
            'is_mock_location' => false,
            'hasil' => array_fill(0, 5, HasilIndikator::SesuaiStandar->value),
        ]);
}

test('cache geocode grid 4 desimal: dua laporan cell sama → Nominatim dipanggil sekali; cell berbeda → dipanggil lagi', function () {
    $calls = 0;
    Http::fake(function ($request) use (&$calls) {
        if (str_contains($request->url(), 'nominatim.openstreetmap.org')) {
            $calls++;
        }

        return Http::response(['display_name' => 'Jl. Uji No 1, Serang'], 200);
    });

    $pengawas = User::factory()->create(['role' => 'pengawas']);

    $dapurA = Dapur::factory()->create([
        'nama' => 'Dapur Geocode Grid A',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $dapurB = Dapur::factory()->create([
        'nama' => 'Dapur Geocode Grid B',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $dapurC = Dapur::factory()->create([
        'nama' => 'Dapur Geocode Grid C',
        'latitude' => -6.1353,
        'longitude' => 106.1569,
        'geofence_radius_m' => 150,
    ]);
    $pengawas->dapurs()->attach([$dapurA->id, $dapurB->id, $dapurC->id]);

    // -6.13524, 106.15684 dan -6.13521, 106.15681 → cell 4 desimal sama (-6.1352, 106.1568),
    // walaupun dapur yang dilaporkan berbeda.
    wmPostLaporan($this, $pengawas, $dapurA, -6.13524, 106.15684, [18, 22, 30])->assertRedirect(route('pengawas.laporan.index'));
    wmPostLaporan($this, $pengawas, $dapurB, -6.13521, 106.15681, [40, 50, 60])->assertRedirect(route('pengawas.laporan.index'));

    expect($calls)->toBe(1, 'Nominatim harus dipanggil sekali untuk koordinat dalam cell 4 desimal yang sama');

    // Cell berbeda (-6.1353, 106.1569 ≠ cell -6.1352, 106.1568), radius geofence terpenuhi
    // (jarak 0 m ke dapur C) → Nominatim dipanggil ulang.
    wmPostLaporan($this, $pengawas, $dapurC, -6.1353, 106.1569, [70, 80, 90])->assertRedirect(route('pengawas.laporan.index'));

    expect($calls)->toBe(2, 'Nominatim harus dipanggil untuk cell 4 desimal yang berbeda');
});

test('Nominatim gagal: hasil gagal di-cache 10 menit (sentinel null, bukan miss) → tidak dipanggil ulang, laporan tetap sukses', function () {
    $calls = 0;
    Http::fake(function ($request) use (&$calls) {
        if (str_contains($request->url(), 'nominatim.openstreetmap.org')) {
            $calls++;

            throw new ConnectionException('Nominatim offline');
        }

        return Http::response(['display_name' => 'Jl. Uji No 1, Serang'], 200);
    });

    $dapurA = Dapur::factory()->create([
        'nama' => 'Dapur Geocode Gagal A',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $dapurB = Dapur::factory()->create([
        'nama' => 'Dapur Geocode Gagal B',
        'latitude' => -6.1352,
        'longitude' => 106.1568,
        'geofence_radius_m' => 150,
    ]);
    $pengawas = User::factory()->create(['role' => 'pengawas']);
    $pengawas->dapurs()->attach([$dapurA->id, $dapurB->id]);

    // Cell sama (-6.1352, 106.1568): Nominatim gagal di post pertama → null
    // disimpan ke cache (sentinel) → post kedua di cell sama tidak boleh
    // memanggil Nominatim ulang, tapi laporan tetap sukses dengan address null.
    wmPostLaporan($this, $pengawas, $dapurA, -6.13524, 106.15684, [18, 22, 30])->assertRedirect(route('pengawas.laporan.index'));
    wmPostLaporan($this, $pengawas, $dapurB, -6.13521, 106.15681, [40, 50, 60])->assertRedirect(route('pengawas.laporan.index'));

    expect($calls)->toBe(1, 'Nominatim tidak boleh dipanggil ulang untuk cell yang gagal di-cache');
    expect(Laporan::latest()->first()->address)->toBeNull();
});
