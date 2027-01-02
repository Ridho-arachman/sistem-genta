<?php

namespace App\Services;

use Carbon\Carbon;
use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Watermark server-side bergaya GPS Map Camera pada foto laporan pengawas:
 * panel gelap semi-transparan rounded di bagian bawah foto berisi thumbnail
 * peta OSM (2x2 tile) + pin lokasi, alamat reverse-geocode, koordinat,
 * tanggal/jam WIB, akurasi, jarak, dan nama dapur. Semua digambar burned-in
 * via GD + font TTF Inter (OFL) yang dibundel di resources/fonts.
 * Output akhir WebP kualitas 82 (EXIF luruh setelah decode); bila GD dalam
 * image ini tidak punya dukungan WebP, fallback ke JPEG kualitas 85.
 */
class LaporanWatermarkService
{
    private const TILE_SIZE = 256;

    private const MAX_TILE_BYTES = 512 * 1024;

    private const MAX_TILE_PIXELS = 512;

    private const COLOR_PANEL = [8, 12, 20, 34];

    private const COLOR_HEADER = [230, 198, 106];

    private const COLOR_TEXT = [255, 255, 255];

    private const COLOR_SECONDARY = [241, 245, 249];

    private const COLOR_ATTRIBUTION = [214, 222, 232];

    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Terapkan watermark ke WebP (overlay burned-in, dimensi foto tidak berubah).
     *
     * @param  string  $webpBytes  WebP hasil re-encode bersih (belum ber-watermark; EXIF sudah luruh)
     * @return string Bytes WebP sudah diberi watermark (fallback: bytes asli bila gagal decode; JPEG bila imagewebp tidak tersedia)
     */
    public function apply(
        string $webpBytes,
        float $latitude,
        float $longitude,
        float $accuracyMeter,
        float $distanceMeter,
        string $dapurName,
        ?string $address,
        Carbon $waktu
    ): string {
        $source = @imagecreatefromstring($webpBytes);
        if ($source === false) {
            return $webpBytes;
        }

        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }
        imagealphablending($source, true);

        $width = imagesx($source);
        $height = imagesy($source);

        // Foto uji/degenerate 1x1 tidak punya ruang untuk overlay; biarkan apa adanya.
        if ($width < 32 || $height < 32) {
            $bytes = $this->encodeOutput($source);
            imagedestroy($source);

            return is_string($bytes) && $bytes !== '' ? $bytes : $webpBytes;
        }

        $layout = $this->buildLayout(
            $width,
            $height,
            $latitude,
            $longitude,
            $accuracyMeter,
            $distanceMeter,
            $dapurName,
            $address,
            $waktu
        );

        $panel = $layout['panel'];
        $panelColor = imagecolorallocatealpha($source, ...self::COLOR_PANEL);
        $points = $this->roundedRectPoints(
            $panel['x'],
            $panel['y'],
            $panel['x'] + $panel['width'],
            $panel['y'] + $panel['height'],
            $panel['radius']
        );
        imagefilledpolygon($source, $points, $panelColor);

        $map = $layout['map'];
        $mapImage = $this->buildMapImage($latitude, $longitude, $map['size']);
        imagecopy($source, $mapImage, $map['x'], $map['y'], 0, 0, $map['size'], $map['size']);
        imagedestroy($mapImage);

        $this->drawPin($source, $map['pin_x'], $map['pin_y'], $map['size']);

        $attribution = $layout['attribution'];
        foreach ($attribution['lines'] as $attrLine) {
            $this->drawText($source, $attrLine, $attribution['color']);
        }

        foreach ($layout['lines'] as $line) {
            $this->drawText($source, $line, $line['color']);
        }

        $bytes = $this->encodeOutput($source);
        imagedestroy($source);

        return is_string($bytes) && $bytes !== '' ? $bytes : $webpBytes;
    }

    /**
     * Encode gambar akhir ke WebP kualitas 82. Bila GD dalam image ini tidak
     * punya dukungan WebP (fungsi imagewebp tidak terdefinisi, mis. build
     * GD tanpa WebP), fallback ke JPEG kualitas 85 agar laporan tetap
     * tersimpan — dokumentasikan di docs/PERFORMANCE.md.
     */
    private function encodeOutput(GdImage $image): string|false
    {
        if (function_exists('imagewebp')) {
            ob_start();
            $ok = imagewebp($image, null, 82);
            $bytes = ob_get_clean();

            return $ok ? $bytes : false;
        }

        ob_start();
        $ok = imagejpeg($image, null, 85);
        $bytes = ob_get_clean();

        return $ok ? $bytes : false;
    }

    /**
     * Hitung layout deterministik overlay (posisi panel, peta, pin, baris teks).
     * Dipisah dari rendering agar dapat diuji tanpa menyentuh jaringan.
     *
     * @return array{
     *   panel: array{x:int,y:int,width:int,height:int,radius:int},
     *   map: array{x:int,y:int,size:int,pin_x:int,pin_y:int},
     *   attribution: array{text:string,x:int,y:int,font:string,scale:int,size:int,color:array{int,int,int},lines:array<int, array{text:string,x:int,y:int,size:int,font:string,bold:bool,width:int,height:int}>},
     *   lines: array<int, array{text:string,kind:string,x:int,y:int,size:int,font:string,bold:bool,width:int,height:int,color:array{int,int,int}}>
     * }
     */
    public function buildLayout(
        int $width,
        int $height,
        float $latitude,
        float $longitude,
        float $accuracyMeter,
        float $distanceMeter,
        string $dapurName,
        ?string $address,
        Carbon $waktu
    ): array {
        $regular = $this->fontPath(false);
        $semiBold = $this->fontPath(true);

        $margin = max(6, (int) round($width * 0.012));
        $padding = max(6, (int) round($width * 0.0095));
        $gap = max(7, (int) round($width * 0.011));

        $bodySize = max(11, (int) round($width * 0.017));
        $addressSize = max(13, (int) round($bodySize * 1.28));
        $headerSize = max(10, (int) round($bodySize * 0.72));
        $attrSize = max(10, (int) round($bodySize * 0.65));

        $mapSize = (int) max(84, min(120, (int) round($width * 0.10)));
        $mapSize = min($mapSize, max(72, (int) floor($height * 0.30)));

        // GPS Map Camera style: panel kiri-bawah, tidak full-width
        // Text max width dihitung dulu untuk panel yang lebih kecil
        $textMaxWidth = max(100, (int) round($width * 0.22));
        $panelX = $margin;
        // Panel width hanya mencakup peta + teks, tidak full-width foto
        $panelWidth = $mapSize + $gap + $textMaxWidth + 2 * $padding;
        $mapX = $panelX + $padding;
        $textX = $mapX + $mapSize + $gap;
        $textRight = $panelX + $panelWidth - $padding;

        $attributionText = $this->tileAttribution();
        $attributionLines = $this->wrapTextToWidth(
            $attributionText,
            $attrSize,
            $regular,
            max(1, $panelWidth - 2 * $padding)
        );

        $addressClean = $address !== null ? trim(htmlspecialchars_decode($address, ENT_QUOTES)) : '';
        $addressClean = trim((string) preg_replace('/\s+/u', ' ', $addressClean));
        if ($addressClean === '') {
            $addressClean = 'Alamat tidak tersedia';
        }
        $addressLines = $this->wrapTextToWidth(
            $addressClean,
            $addressSize,
            $semiBold,
            $textMaxWidth,
            3
        );

        $dapurDisplay = trim(htmlspecialchars_decode($dapurName, ENT_QUOTES));
        $dapurDisplay = trim((string) preg_replace('/\s+/u', ' ', $dapurDisplay));
        if ($dapurDisplay === '') {
            $dapurDisplay = '-';
        }
        $dapurLines = $this->wrapTextToWidth(
            'Dapur: '.$dapurDisplay,
            $bodySize,
            $regular,
            $textMaxWidth
        );

        $waktuWib = $waktu->copy()->setTimezone('Asia/Jakarta');
        $tanggal = sprintf(
            '%s, %02d %s %d %02d:%02d WIB',
            self::HARI[$waktuWib->dayOfWeek],
            $waktuWib->day,
            self::BULAN[$waktuWib->month],
            $waktuWib->year,
            $waktuWib->hour,
            $waktuWib->minute
        );

        $lineDefs = [];
        $addLine = function (string $text, string $kind, int $size, string $font, bool $bold, array $color) use (&$lineDefs): void {
            $lineDefs[] = compact('text', 'kind', 'size', 'font', 'bold', 'color');
        };

        $addLine('Laporan Pengawasan - Terverifikasi Server', 'header', $headerSize, $regular, false, self::COLOR_HEADER);
        foreach ($addressLines as $line) {
            $addLine($line, 'address', $addressSize, $semiBold, true, self::COLOR_TEXT);
        }
        $addLine(sprintf(
            'Lat %s Long %s',
            number_format($latitude, 6, '.', ''),
            number_format($longitude, 6, '.', '')
        ), 'coords', $bodySize, $regular, false, self::COLOR_SECONDARY);
        $addLine($tanggal, 'datetime', $bodySize, $regular, false, self::COLOR_SECONDARY);
        $addLine(sprintf('Akurasi %.0f m | Jarak %.0f m', $accuracyMeter, $distanceMeter), 'verification', $bodySize, $regular, false, self::COLOR_SECONDARY);
        foreach ($dapurLines as $line) {
            $addLine($line, 'dapur', $bodySize, $regular, false, self::COLOR_SECONDARY);
        }

        $textBlockHeight = 0;
        foreach ($lineDefs as $def) {
            $textBlockHeight += $this->lineAdvance($def['size']);
        }

        $attrGap = max(4, (int) round($width * 0.004));
        $attrLineAdvance = $this->lineAdvance($attrSize);
        $attrBlockHeight = count($attributionLines) * $attrLineAdvance;

        $contentHeight = max($mapSize, $textBlockHeight);
        $panelHeight = $contentHeight + $attrGap + $attrBlockHeight + 2 * $padding;
        $panelY = $height - $margin - $panelHeight;

        $mapY = $panelY + $padding + intdiv($contentHeight - $mapSize, 2);
        $textTop = $panelY + $padding + intdiv($contentHeight - $textBlockHeight, 2);

        $lineItems = [];
        $cursor = $textTop;
        foreach ($lineDefs as $def) {
            $metric = $this->measureText($def['text'], $def['size'], $def['font']);
            $baseline = $cursor + $this->ascender($def['size'], $def['font']);
            $lineItems[] = [
                'text' => $def['text'],
                'kind' => $def['kind'],
                'x' => $textX,
                'y' => $baseline,
                'size' => $def['size'],
                'font' => $def['font'],
                'bold' => $def['bold'],
                'width' => $metric['width'],
                'height' => $metric['height'],
                'color' => $def['color'],
            ];
            $cursor += $this->lineAdvance($def['size']);
        }

        $attrTop = $panelY + $padding + $contentHeight + $attrGap;
        $attrLineItems = [];
        $attrCursor = $attrTop;
        foreach ($attributionLines as $line) {
            $metric = $this->measureText($line, $attrSize, $regular);
            $attrLineItems[] = [
                'text' => $line,
                'x' => $mapX,
                'y' => $attrCursor + $this->ascender($attrSize, $regular),
                'size' => $attrSize,
                'font' => $regular,
                'bold' => false,
                'width' => $metric['width'],
                'height' => $metric['height'],
            ];
            $attrCursor += $attrLineAdvance;
        }

        [, $xFloat, $yFloat, $startX, $startY] = $this->tileCoordinates($latitude, $longitude);
        $pinX = $mapX + (int) round(($xFloat - $startX) * $mapSize / 2);
        $pinY = $mapY + (int) round(($yFloat - $startY) * $mapSize / 2);

        return [
            'panel' => [
                'x' => $panelX,
                'y' => $panelY,
                'width' => $panelWidth,
                'height' => $panelHeight,
                'radius' => max(6, (int) round($width * 0.008)),  // Kurangi radius untuk overlay yang lebih padat
            ],
            'map' => [
                'x' => $mapX,
                'y' => $mapY,
                'size' => $mapSize,
                'pin_x' => $pinX,
                'pin_y' => $pinY,
            ],
            'attribution' => [
                'text' => $attributionText,
                'x' => $attrLineItems[0]['x'] ?? $mapX,
                'y' => $attrLineItems[0]['y'] ?? ($attrTop + $this->ascender($attrSize, $regular)),
                'font' => 'Inter-Regular',
                'scale' => 1,
                'size' => $attrSize,
                'color' => self::COLOR_ATTRIBUTION,
                'lines' => $attrLineItems,
            ],
            'lines' => $lineItems,
        ];
    }

    private function fontPath(bool $semiBold): string
    {
        return resource_path('fonts/Inter-'.($semiBold ? 'SemiBold' : 'Regular').'.ttf');
    }

    /**
     * @return array{width:int,height:int,minY:int,maxY:int}
     */
    private function measureText(string $text, int $size, string $font): array
    {
        $bbox = @imagettfbbox($size, 0, $font, $text);
        if ($bbox === false) {
            return ['width' => 0, 'height' => 0, 'minY' => 0, 'maxY' => 0];
        }

        $xs = [$bbox[0], $bbox[2], $bbox[4], $bbox[6]];
        $ys = [$bbox[1], $bbox[3], $bbox[5], $bbox[7]];

        return [
            'width' => (int) (max($xs) - min($xs)),
            'height' => (int) (max($ys) - min($ys)),
            'minY' => (int) min($ys),
            'maxY' => (int) max($ys),
        ];
    }

    private function ascender(int $size, string $font): int
    {
        $bbox = @imagettfbbox($size, 0, $font, 'Ágjpqy');
        if ($bbox === false) {
            return $size;
        }

        return (int) max(1, -min($bbox[1], $bbox[3], $bbox[5], $bbox[7]));
    }

    private function lineAdvance(int $size): int
    {
        return max($size + 2, (int) round($size * 1.36));
    }

    /**
     * @return array<string, string>
     */
    private function tileConfig(): array
    {
        $url = trim((string) config('geotag.osm_tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'));
        $attribution = trim((string) config('geotag.osm_tile_attribution', '© OpenStreetMap contributors'));
        if ($attribution === '') {
            $attribution = '© OpenStreetMap contributors';
        }
        $userAgent = trim((string) config('geotag.osm_tile_user_agent', 'sistem-genta/1.0 (+https://github.com/Ridho-arachman/sistem-genta)'));
        if ($userAgent === '') {
            $userAgent = 'sistem-genta/1.0 (+https://github.com/Ridho-arachman/sistem-genta)';
        }

        return ['url' => $url, 'attribution' => $attribution, 'user_agent' => $userAgent];
    }

    private function tileAttribution(): string
    {
        return $this->tileConfig()['attribution'];
    }

    private function isValidTileTemplate(string $template): bool
    {
        if ($template === '' || preg_match('/\s/', $template) === 1) {
            return false;
        }
        if (! str_contains($template, '{z}') || ! str_contains($template, '{x}') || ! str_contains($template, '{y}')) {
            return false;
        }

        $parts = parse_url($template);
        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            return false;
        }

        return in_array(strtolower($parts['scheme']), ['https', 'http'], true);
    }

    private function tileTimeout(): int
    {
        return max(1, min(10, (int) config('geotag.osm_tile_timeout', 4)));
    }

    private function cacheMaxFiles(): int
    {
        return max(4, min(10000, (int) config('geotag.osm_tile_cache_max_files', 512)));
    }

    /**
     * @return array{0:int,1:float,2:float,3:int,4:int}
     */
    private function tileCoordinates(float $latitude, float $longitude): array
    {
        $zoom = max(1, min(19, (int) config('geotag.osm_tile_zoom', 16)));
        $n = 2 ** $zoom;
        $xFloat = ($longitude + 180.0) / 360.0 * $n;
        $latRad = deg2rad(max(-85.05112878, min(85.05112878, $latitude)));
        $yFloat = (1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0 * $n;

        return [$zoom, $xFloat, $yFloat, (int) floor($xFloat - 0.5), (int) floor($yFloat - 0.5)];
    }

    private function buildMapImage(float $latitude, float $longitude, int $mapSize): GdImage
    {
        $template = $this->tileConfig()['url'];
        if (! $this->isValidTileTemplate($template)) {
            return $this->fallbackMapImage($mapSize);
        }

        [$zoom, , , $startX, $startY] = $this->tileCoordinates($latitude, $longitude);
        $maxTile = (2 ** $zoom) - 1;

        $tiles = [];
        $missing = [];
        $disk = null;
        try {
            $disk = Storage::disk('local');
        } catch (\Throwable) {
            $disk = null;
        }

        // Sertakan hash sumber tile di path cache agar ganti penyedia tidak memakai tile lama.
        $sourceKey = substr(sha1($template), 0, 12);
        $cacheBase = trim((string) config('geotag.osm_tile_cache_path', 'osm-tiles'), '/').'/'.$sourceKey;

        for ($dy = 0; $dy < 2; $dy++) {
            for ($dx = 0; $dx < 2; $dx++) {
                $tx = (($startX + $dx) % (2 ** $zoom) + (2 ** $zoom)) % (2 ** $zoom);
                $ty = max(0, min($maxTile, $startY + $dy));
                $key = $dx.'-'.$dy;
                $cachePath = "{$cacheBase}/{$zoom}/{$tx}/{$ty}.png";

                if ($disk !== null) {
                    try {
                        if ($disk->exists($cachePath)) {
                            $cached = $this->decodeTileImage((string) $disk->get($cachePath));
                            if ($cached !== null) {
                                $tiles[$key] = $cached;

                                continue;
                            }
                        }
                    } catch (\Throwable) {
                        // Cache gagal dibaca tidak boleh menggagalkan watermark.
                    }
                }

                $missing[$key] = ['x' => $tx, 'y' => $ty, 'path' => $cachePath];
            }
        }

        if ($missing !== []) {
            $responses = $this->fetchTiles($missing, $zoom, $template);
            foreach ($missing as $key => $tile) {
                $response = $responses[$key] ?? null;
                if (! $response instanceof Response || ! $response->successful()) {
                    continue;
                }
                $contentLength = $response->header('Content-Length');
                if (is_numeric($contentLength) && (int) $contentLength > self::MAX_TILE_BYTES) {
                    continue;
                }
                $bytes = $response->body();
                $image = $this->decodeTileImage($bytes);
                if ($image === null) {
                    continue;
                }
                $tiles[$key] = $image;
                if ($disk !== null) {
                    try {
                        $disk->put($tile['path'], $bytes);
                    } catch (\Throwable) {
                        // Cache gagal ditulis tidak boleh menggagalkan watermark.
                    }
                }
            }
        }

        if ($disk !== null) {
            $this->pruneTileCache($disk, $cacheBase, $this->cacheMaxFiles());
        }

        if (count($tiles) !== 4) {
            foreach ($tiles as $image) {
                imagedestroy($image);
            }

            return $this->fallbackMapImage($mapSize);
        }

        $composite = imagecreatetruecolor(2 * self::TILE_SIZE, 2 * self::TILE_SIZE);
        foreach ($tiles as $key => $image) {
            [$dx, $dy] = array_map('intval', explode('-', $key));
            imagecopyresampled(
                $composite,
                $image,
                $dx * self::TILE_SIZE,
                $dy * self::TILE_SIZE,
                0,
                0,
                self::TILE_SIZE,
                self::TILE_SIZE,
                imagesx($image),
                imagesy($image)
            );
            imagedestroy($image);
        }

        $map = imagecreatetruecolor($mapSize, $mapSize);
        imagecopyresampled($map, $composite, 0, 0, 0, 0, $mapSize, $mapSize, 2 * self::TILE_SIZE, 2 * self::TILE_SIZE);
        imagedestroy($composite);

        return $map;
    }

    private function decodeTileImage(string $bytes): ?GdImage
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_TILE_BYTES) {
            return null;
        }
        $dims = @getimagesizefromstring($bytes);
        if ($dims === false
            || $dims[0] < 1
            || $dims[1] < 1
            || $dims[0] > self::MAX_TILE_PIXELS
            || $dims[1] > self::MAX_TILE_PIXELS) {
            return null;
        }
        $image = @imagecreatefromstring($bytes);

        return $image !== false ? $image : null;
    }

    private function pruneTileCache(Filesystem $disk, string $cacheBase, int $maxFiles): void
    {
        try {
            $files = $disk->allFiles($cacheBase);
            if (count($files) <= $maxFiles) {
                return;
            }
            $entries = [];
            foreach ($files as $file) {
                try {
                    $entries[] = [$disk->lastModified($file), $file];
                } catch (\Throwable) {
                    $entries[] = [0, $file];
                }
            }
            usort($entries, fn (array $a, array $b): int => $a[0] <=> $b[0]);
            $remove = count($entries) - $maxFiles;
            for ($i = 0; $i < $remove; $i++) {
                try {
                    $disk->delete($entries[$i][1]);
                } catch (\Throwable) {
                    // Abaikan kegagalan eviction satu file.
                }
            }
        } catch (\Throwable) {
            // Prune cache tidak boleh menggagalkan watermark.
        }
    }

    /**
     * @param  array<string, array{x:int,y:int,path:string}>  $missing
     * @return array<string, mixed>
     */
    private function fetchTiles(array $missing, int $zoom, string $template): array
    {
        if (! $this->isValidTileTemplate($template)) {
            return [];
        }

        $timeout = $this->tileTimeout();
        $userAgent = $this->tileConfig()['user_agent'];

        try {
            return Http::pool(function (Pool $pool) use ($missing, $template, $zoom, $timeout, $userAgent): array {
                $requests = [];
                foreach ($missing as $key => $tile) {
                    $url = str_replace(
                        ['{z}', '{x}', '{y}'],
                        [(string) $zoom, (string) $tile['x'], (string) $tile['y']],
                        $template
                    );
                    $requests[$key] = $pool->as($key)
                        ->timeout($timeout)
                        ->withoutRedirecting()
                        ->withHeaders(['User-Agent' => $userAgent])
                        ->get($url);
                }

                return $requests;
            });
        } catch (\Throwable) {
            return [];
        }
    }

    private function fallbackMapImage(int $mapSize): GdImage
    {
        $map = imagecreatetruecolor($mapSize, $mapSize);
        $bg = imagecolorallocate($map, 209, 216, 224);
        imagefilledrectangle($map, 0, 0, $mapSize - 1, $mapSize - 1, $bg);

        $grid = imagecolorallocate($map, 190, 198, 208);
        $step = max(16, intdiv($mapSize, 6));
        for ($i = $step; $i < $mapSize; $i += $step) {
            imageline($map, $i, 0, $i, $mapSize - 1, $grid);
            imageline($map, 0, $i, $mapSize - 1, $i, $grid);
        }

        $road = imagecolorallocate($map, 255, 255, 255);
        imagesetthickness($map, max(1, intdiv($mapSize, 90)));
        imageline($map, 0, (int) round($mapSize * 0.72), $mapSize - 1, (int) round($mapSize * 0.24), $road);

        $border = imagecolorallocate($map, 80, 90, 105);
        imagesetthickness($map, max(1, intdiv($mapSize, 120)));
        imagerectangle($map, 0, 0, $mapSize - 1, $mapSize - 1, $border);

        $label = 'Peta tidak tersedia';
        $labelSize = $this->fallbackLabelFontSize($mapSize);
        $font = $this->fontPath(true);
        $sideMargin = max(4, (int) round($mapSize * 0.08));
        $lines = $this->wrapTextToWidth($label, $labelSize, $font, max(20, $mapSize - 2 * $sideMargin));
        $lineAdvance = $this->lineAdvance($labelSize);
        $blockHeight = count($lines) * $lineAdvance;
        $top = max(4, $mapSize - $sideMargin - $blockHeight);
        $ascender = $this->ascender($labelSize, $font);
        $labelColor = imagecolorallocate($map, 55, 65, 81);
        foreach ($lines as $index => $line) {
            $width = $this->measureText($line, $labelSize, $font)['width'];
            $x = max(0, intdiv($mapSize - $width, 2));
            $baseline = $top + $ascender + $index * $lineAdvance;
            @imagettftext($map, $labelSize, 0, $x, $baseline, $labelColor, $font, $line);
        }

        return $map;
    }

    public function fallbackLabelFontSize(int $mapSize): int
    {
        return max(10, (int) round($mapSize * 0.072));
    }

    private function drawPin(GdImage $image, int $tipX, int $tipY, int $mapSize): void
    {
        $radius = max(6, (int) round($mapSize * 0.055));
        $outline = max(1, (int) round($radius * 0.22));
        $cx = $tipX;
        $cy = max($radius + $outline, $tipY - (int) round($radius * 2.4));

        $white = imagecolorallocate($image, 255, 255, 255);
        $red = imagecolorallocate($image, 220, 38, 38);
        $darkRed = imagecolorallocate($image, 127, 29, 29);

        $shadow = imagecolorallocatealpha($image, 0, 0, 0, 80);
        imagefilledellipse($image, $tipX, $tipY, (int) round($radius * 1.8), (int) round($radius * 0.7), $shadow);

        $outerRadius = $radius + $outline;
        imagefilledellipse($image, $cx, $cy, 2 * $outerRadius, 2 * $outerRadius, $white);
        imagefilledpolygon($image, [
            $tipX, $tipY,
            $cx - (int) round($outerRadius * 0.95), $cy + (int) round($outerRadius * 0.35),
            $cx + (int) round($outerRadius * 0.95), $cy + (int) round($outerRadius * 0.35),
        ], $white);

        imagefilledellipse($image, $cx, $cy, 2 * $radius, 2 * $radius, $red);
        imagefilledpolygon($image, [
            $tipX, $tipY - $outline,
            $cx - (int) round($radius * 0.95), $cy + (int) round($radius * 0.35),
            $cx + (int) round($radius * 0.95), $cy + (int) round($radius * 0.35),
        ], $red);

        imagefilledellipse($image, $cx, $cy, (int) round($radius * 0.9), (int) round($radius * 0.9), $white);
        imagefilledellipse($image, $cx, $cy, (int) round($radius * 0.34), (int) round($radius * 0.34), $darkRed);
    }

    /**
     * @return array<int, int>
     */
    private function roundedRectPoints(int $x1, int $y1, int $x2, int $y2, int $radius): array
    {
        $radius = max(0, min($radius, intdiv(min($x2 - $x1, $y2 - $y1), 2)));
        if ($radius === 0) {
            return [$x1, $y1, $x2, $y1, $x2, $y2, $x1, $y2];
        }

        $points = [];
        $segments = 8;
        $corners = [
            [$x2 - $radius, $y1 + $radius, -90, 0],
            [$x2 - $radius, $y2 - $radius, 0, 90],
            [$x1 + $radius, $y2 - $radius, 90, 180],
            [$x1 + $radius, $y1 + $radius, 180, 270],
        ];

        foreach ($corners as [$cx, $cy, $start, $end]) {
            for ($i = 0; $i <= $segments; $i++) {
                $angle = deg2rad($start + ($end - $start) * $i / $segments);
                $points[] = (int) round($cx + $radius * cos($angle));
                $points[] = (int) round($cy + $radius * sin($angle));
            }
        }

        return $points;
    }

    /**
     * @param  array{text:string,x:int,y:int,size:int,font:string}  $line
     * @param  array{int,int,int}  $rgb
     */
    private function drawText(GdImage $image, array $line, array $rgb): void
    {
        if ($line['text'] === '') {
            return;
        }

        $color = imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
        @imagettftext($image, $line['size'], 0, $line['x'], $line['y'], $color, $line['font'], $line['text']);
    }

    /**
     * Wrap teks berbasis lebar piksel font TTF. Bila $maxLines diisi, hanya
     * baris terakhir yang dipotong dengan "..." agar selalu muat.
     *
     * @return array<int, string>
     */
    private function wrapTextToWidth(string $text, int $size, string $font, int $maxWidth, ?int $maxLines = null): array
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return [];
        }

        $maxWidth = max(1, $maxWidth);
        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }
            $candidate = $current === '' ? $word : $current.' '.$word;
            if ($this->measureText($candidate, $size, $font)['width'] <= $maxWidth) {
                $current = $candidate;

                continue;
            }
            if ($current !== '') {
                $lines[] = $current;
                $current = '';
            }

            while ($this->measureText($word, $size, $font)['width'] > $maxWidth) {
                $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $prefix = '';
                $rest = '';
                foreach ($chars as $index => $char) {
                    $try = $prefix.$char;
                    if ($prefix !== '' && $this->measureText($try, $size, $font)['width'] > $maxWidth) {
                        $rest = implode('', array_slice($chars, $index));
                        break;
                    }
                    $prefix = $try;
                }
                if ($prefix === '') {
                    $prefix = $chars[0] ?? '';
                    $rest = implode('', array_slice($chars, 1));
                }
                $lines[] = $prefix;
                $word = $rest;
                if ($word === '') {
                    break;
                }
            }

            if ($word !== '') {
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if ($maxLines !== null && count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = rtrim($lines[$maxLines - 1]);
            $ellipsis = '...';
            while ($last !== '' && $this->measureText($last.$ellipsis, $size, $font)['width'] > $maxWidth) {
                $last = mb_substr($last, 0, max(0, mb_strlen($last) - 1));
            }
            $last = rtrim($last).$ellipsis;
            if ($this->measureText($last, $size, $font)['width'] > $maxWidth) {
                $last = $ellipsis;
            }
            $lines[$maxLines - 1] = $last;
        }

        return $lines;
    }
}
