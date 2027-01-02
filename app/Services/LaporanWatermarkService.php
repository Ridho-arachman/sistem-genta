<?php

namespace App\Services;

use Carbon\Carbon;
use GdImage;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Watermark server-side bergaya GPS Map Camera pada foto laporan pengawas:
 * panel gelap semi-transparan di bagian bawah foto berisi thumbnail peta OSM
 * (2x2 tile) + pin lokasi, alamat reverse-geocode, koordinat, tanggal/jam WIB,
 * akurasi, jarak, dan nama dapur. Semua digambar burned-in via GD.
 */
class LaporanWatermarkService
{
    private const TEXT_FONT = 5;

    private const TEXT_FONT_WIDTH = 9;

    private const TEXT_FONT_HEIGHT = 15;

    private const TILE_SIZE = 256;

    private const COLOR_PANEL = [8, 12, 20, 34];

    private const COLOR_HEADER = [255, 213, 79];

    private const COLOR_TEXT = [255, 255, 255];

    private const COLOR_ATTRIBUTION = [224, 224, 224];

    private const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const BULAN = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Terapkan watermark ke JPEG (overlay burned-in, dimensi foto tidak berubah).
     *
     * @param  string  $jpegBytes  JPEG hasil re-encode (belum ber-watermark)
     * @return string Bytes JPEG sudah diberi watermark (fallback: bytes asli bila gagal decode)
     */
    public function apply(
        string $jpegBytes,
        float $latitude,
        float $longitude,
        float $accuracyMeter,
        float $distanceMeter,
        string $dapurName,
        ?string $address,
        Carbon $waktu
    ): string {
        $source = @imagecreatefromstring($jpegBytes);
        if ($source === false) {
            return $jpegBytes;
        }

        if (! imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }
        imagealphablending($source, true);

        $width = imagesx($source);
        $height = imagesy($source);

        // Foto uji/degenerate 1x1 tidak punya ruang untuk overlay; biarkan apa adanya.
        if ($width < 32 || $height < 32) {
            ob_start();
            imagejpeg($source, null, 85);
            $tiny = ob_get_clean();
            imagedestroy($source);

            return is_string($tiny) && $tiny !== '' ? $tiny : $jpegBytes;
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
            $this->drawText(
                $source,
                $attrLine['text'],
                $attrLine['x'],
                $attrLine['y'],
                $attribution['scale'],
                $attribution['font'],
                self::COLOR_ATTRIBUTION
            );
        }

        foreach ($layout['lines'] as $line) {
            $this->drawText(
                $source,
                $line['text'],
                $line['x'],
                $line['y'],
                $line['scale'],
                $line['font'],
                $line['color']
            );
        }

        ob_start();
        imagejpeg($source, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($source);

        return is_string($bytes) && $bytes !== '' ? $bytes : $jpegBytes;
    }

    /**
     * Hitung layout deterministik overlay (posisi panel, peta, pin, baris teks).
     * Dipisah dari rendering agar dapat diuji tanpa menyentuh jaringan.
     *
     * @return array{
     *   panel: array{x:int,y:int,width:int,height:int,radius:int},
     *   map: array{x:int,y:int,size:int,pin_x:int,pin_y:int},
     *   attribution: array{text:string,x:int,y:int,font:int,scale:int,lines:array<int, array{text:string,x:int,y:int}>},
     *   lines: array<int, array{text:string,kind:string,x:int,y:int,scale:int,font:int,color:array{int,int,int}}>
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
        $scale = max(1, intdiv($width, 640));
        $margin = max(8, (int) round($width * 0.015));
        $padding = max(10, (int) round($width * 0.012));
        $gap = max(10, (int) round($width * 0.014));

        $mapSize = (int) max(140, min(720, (int) round($width * 0.20)));
        $mapSize = (int) min($mapSize, max(120, (int) floor($height * 0.5)));

        $panelX = $margin;
        $panelWidth = max(1, $width - 2 * $margin);
        $mapX = $panelX + $padding;
        $textX = $mapX + $mapSize + $gap;
        $textRight = $panelX + $panelWidth - $padding;
        $textMaxWidth = max(1, $textRight - $textX);
        $maxChars = max(10, intdiv($textMaxWidth, self::TEXT_FONT_WIDTH * $scale));

        $attributionText = $this->toLatin1(
            trim((string) config('geotag.osm_tile_attribution', '© OpenStreetMap contributors'))
        );
        if ($attributionText === '') {
            $attributionText = $this->toLatin1('© OpenStreetMap contributors');
        }

        $attrFont = $mapSize < 190 ? 1 : 2;
        $attrScale = max(1, intdiv($mapSize, 300));
        while ($attrScale > 1 && strlen($attributionText) * imagefontwidth($attrFont) * $attrScale > $mapSize) {
            $attrScale--;
        }
        if (strlen($attributionText) * imagefontwidth($attrFont) * $attrScale > $mapSize) {
            $attrFont = 1;
        }
        $attrCharWidth = imagefontwidth($attrFont) * $attrScale;
        $attrLineHeight = imagefontheight($attrFont) * $attrScale;
        $attrLineGap = max(2, 2 * $attrScale);
        $attrMaxChars = max(8, intdiv($mapSize, $attrCharWidth));
        $attrTextLines = $this->wrapText($attributionText, $attrMaxChars);
        $mapBlockHeight = $mapSize + 4
            + count($attrTextLines) * $attrLineHeight
            + max(0, count($attrTextLines) - 1) * $attrLineGap;

        $lineHeight = self::TEXT_FONT_HEIGHT * $scale + max(2, 4 * $scale);

        $addressClean = $address !== null ? trim($this->toLatin1(htmlspecialchars_decode($address, ENT_QUOTES))) : '';
        if ($addressClean === '') {
            $addressClean = 'Alamat tidak tersedia';
        }

        $maxAddressLines = $scale <= 1 ? 3 : 4;
        $addressLines = $this->wrapText($addressClean, $maxChars, $maxAddressLines);

        $dapurDisplay = trim($this->toLatin1(htmlspecialchars_decode($dapurName, ENT_QUOTES)));
        if ($dapurDisplay === '') {
            $dapurDisplay = '-';
        }
        $dapurLines = $this->wrapText('Dapur: '.$dapurDisplay, $maxChars);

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

        $lines = [];
        $addLine = function (string $text, string $kind) use (&$lines): void {
            $lines[] = ['text' => $text, 'kind' => $kind];
        };

        $addLine('Laporan Pengawasan - Terverifikasi Server', 'header');
        foreach ($addressLines as $line) {
            $addLine($line, 'address');
        }
        $addLine(sprintf(
            'Lat %s Long %s',
            number_format($latitude, 6, '.', ''),
            number_format($longitude, 6, '.', '')
        ), 'coords');
        $addLine($tanggal, 'datetime');
        $addLine(sprintf('Akurasi %.0f m | Jarak %.0f m', $accuracyMeter, $distanceMeter), 'verification');
        foreach ($dapurLines as $line) {
            $addLine($line, 'dapur');
        }

        $textBlockHeight = count($lines) * $lineHeight;
        $contentHeight = max($mapBlockHeight, $textBlockHeight);
        $panelHeight = $contentHeight + 2 * $padding;
        $panelY = $height - $margin - $panelHeight;

        $lineItems = [];
        $lineY = $panelY + $padding;
        foreach ($lines as $index => $line) {
            $lineItems[] = [
                'text' => $line['text'],
                'kind' => $line['kind'],
                'x' => $textX,
                'y' => $lineY + $index * $lineHeight,
                'scale' => $scale,
                'font' => self::TEXT_FONT,
                'color' => $line['kind'] === 'header' ? self::COLOR_HEADER : self::COLOR_TEXT,
            ];
        }

        $mapY = $panelY + $padding;
        [, $xFloat, $yFloat, $startX, $startY] = $this->tileCoordinates($latitude, $longitude);
        $pinX = $mapX + (int) round(($xFloat - $startX) * $mapSize / 2);
        $pinY = $mapY + (int) round(($yFloat - $startY) * $mapSize / 2);

        $attrLineItems = [];
        foreach ($attrTextLines as $index => $text) {
            $lineWidth = strlen($text) * $attrCharWidth;
            $attrLineItems[] = [
                'text' => $text,
                'x' => $mapX + max(0, intdiv($mapSize - $lineWidth, 2)),
                'y' => $mapY + $mapSize + 4 + $index * ($attrLineHeight + $attrLineGap),
            ];
        }

        return [
            'panel' => [
                'x' => $panelX,
                'y' => $panelY,
                'width' => $panelWidth,
                'height' => $panelHeight,
                'radius' => max(8, (int) round($panelWidth * 0.025)),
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
                'y' => $attrLineItems[0]['y'] ?? ($mapY + $mapSize + 4),
                'font' => $attrFont,
                'scale' => $attrScale,
                'lines' => $attrLineItems,
            ],
            'lines' => $lineItems,
        ];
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
        [$zoom, , , $startX, $startY] = $this->tileCoordinates($latitude, $longitude);
        $maxTile = (2 ** $zoom) - 1;

        $tiles = [];
        $missing = [];
        $disk = Storage::disk('local');
        // Sertakan hash sumber tile di path cache agar ganti penyedia tidak memakai tile lama.
        $sourceKey = substr(sha1($this->tileUrlTemplate()), 0, 12);
        $cacheBase = trim((string) config('geotag.osm_tile_cache_path', 'osm-tiles'), '/').'/'.$sourceKey;

        for ($dy = 0; $dy < 2; $dy++) {
            for ($dx = 0; $dx < 2; $dx++) {
                $tx = (($startX + $dx) % (2 ** $zoom) + (2 ** $zoom)) % (2 ** $zoom);
                $ty = max(0, min($maxTile, $startY + $dy));
                $key = $dx.'-'.$dy;
                $cachePath = "{$cacheBase}/{$zoom}/{$tx}/{$ty}.png";

                if ($disk->exists($cachePath)) {
                    $cached = @imagecreatefromstring($disk->get($cachePath));
                    if ($cached !== false) {
                        $tiles[$key] = $cached;

                        continue;
                    }
                }

                $missing[$key] = ['x' => $tx, 'y' => $ty, 'path' => $cachePath];
            }
        }

        if ($missing !== []) {
            $responses = $this->fetchTiles($missing, $zoom);
            foreach ($missing as $key => $tile) {
                $response = $responses[$key] ?? null;
                if (! $response instanceof Response || ! $response->successful()) {
                    continue;
                }
                $bytes = $response->body();
                $image = @imagecreatefromstring($bytes);
                if ($image === false) {
                    continue;
                }
                $tiles[$key] = $image;
                try {
                    $disk->put($tile['path'], $bytes);
                } catch (\Throwable) {
                    // Cache gagal ditulis tidak boleh menggagalkan watermark.
                }
            }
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

    private function tileUrlTemplate(): string
    {
        return (string) config('geotag.osm_tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');
    }

    /**
     * @param  array<string, array{x:int,y:int,path:string}>  $missing
     * @return array<string, mixed>
     */
    private function fetchTiles(array $missing, int $zoom): array
    {
        $template = $this->tileUrlTemplate();
        $timeout = max(1, (int) config('geotag.osm_tile_timeout', 4));
        $userAgent = (string) config('geotag.osm_tile_user_agent', 'Genta/1.0 (contact: admin@example.com)');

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
        $font = $mapSize >= 200 ? 2 : 1;
        $textWidth = strlen($label) * imagefontwidth($font);
        if ($textWidth <= $mapSize - 10) {
            $labelColor = imagecolorallocate($map, 70, 80, 95);
            imagestring($map, $font, intdiv($mapSize - $textWidth, 2), (int) round($mapSize * 0.15), $label, $labelColor);
        }

        return $map;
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
        $segments = 6;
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
     * @param  array{int,int,int}  $rgb
     */
    private function drawText(GdImage $image, string $text, int $x, int $y, int $scale, int $font, array $rgb): void
    {
        if ($text === '') {
            return;
        }

        $scale = max(1, $scale);
        if ($scale === 1) {
            $color = imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);
            imagestring($image, $font, $x, $y, $text, $color);

            return;
        }

        $baseWidth = strlen($text) * imagefontwidth($font);
        $baseHeight = imagefontheight($font);
        $temp = imagecreatetruecolor(max(1, $baseWidth), $baseHeight);
        imagealphablending($temp, false);
        imagesavealpha($temp, true);
        $transparent = imagecolorallocatealpha($temp, 0, 0, 0, 127);
        imagefilledrectangle($temp, 0, 0, max(0, $baseWidth - 1), $baseHeight - 1, $transparent);
        $color = imagecolorallocate($temp, $rgb[0], $rgb[1], $rgb[2]);
        imagestring($temp, $font, 0, 0, $text, $color);

        imagealphablending($image, true);
        imagecopyresized($image, $temp, $x, $y, 0, 0, $baseWidth * $scale, $baseHeight * $scale, $baseWidth, $baseHeight);
        imagedestroy($temp);
    }

    /**
     * Wrap teks per kata; hanya segmen alamat yang boleh dipotong dengan "..." bila
     * melebihi batas baris. Baris lain selalu utuh.
     *
     * @return array<int, string>
     */
    private function wrapText(string $text, int $maxChars, ?int $maxLines = null): array
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));
        if ($text === '') {
            return [];
        }

        $maxChars = max(4, $maxChars);
        $words = explode(' ', $text);
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            while (strlen($word) > $maxChars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = substr($word, 0, $maxChars);
                $word = substr($word, $maxChars);
            }
            if ($word === '') {
                continue;
            }
            $candidate = $current === '' ? $word : $current.' '.$word;
            if (strlen($candidate) <= $maxChars) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if ($maxLines !== null && count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $last = rtrim(substr($lines[$maxLines - 1], 0, max(1, $maxChars - 3)));
            $lines[$maxLines - 1] = $last.'...';
        }

        return $lines;
    }

    private function toLatin1(string $text): string
    {
        if ($text === '' || ! function_exists('iconv') || ! mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }

        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : $text;
    }
}
