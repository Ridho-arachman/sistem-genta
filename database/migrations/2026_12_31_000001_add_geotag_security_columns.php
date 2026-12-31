<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dapur: koordinat + radius geofence.
        Schema::table('dapurs', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable()->after('map_embed_url');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->unsignedSmallInteger('geofence_radius_m')->default(150)->after('longitude');
        });

        // Backfill koordinat dapur dari map_embed_url (polanya: ?q=, &q=, !3d!2d, @lat,lng).
        DB::table('dapurs')
            ->whereNotNull('map_embed_url')
            ->where(function ($query) {
                $query->whereNull('latitude')->orWhereNull('longitude');
            })
            ->chunkById(200, function ($dapurs) {
                foreach ($dapurs as $dapur) {
                    $coords = self::extractCoordsFromEmbedUrl($dapur->map_embed_url ?? '');
                    if ($coords === null) {
                        continue;
                    }

                    [$latitude, $longitude] = $coords;

                    DB::table('dapurs')
                        ->where('id', $dapur->id)
                        ->update([
                            'latitude' => $latitude,
                            'longitude' => $longitude,
                            'geofence_radius_m' => 150,
                        ]);
                }
            });

        // Laporan: kolom keamanan GPS + foto.
        Schema::table('laporans', function (Blueprint $table) {
            $table->decimal('gps_accuracy_m', 8, 2)->nullable()->after('longitude');
            $table->timestamp('gps_captured_at')->nullable()->after('gps_accuracy_m');
            $table->boolean('is_mock_location')->default(false)->after('gps_captured_at');
            $table->decimal('distance_m', 10, 2)->nullable()->after('is_mock_location');
            $table->char('photo_hash', 64)->nullable()->unique()->after('selfie_photo');
        });
    }

    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->dropUnique(['photo_hash']);
            $table->dropColumn([
                'gps_accuracy_m',
                'gps_captured_at',
                'is_mock_location',
                'distance_m',
                'photo_hash',
            ]);
        });

        Schema::table('dapurs', function (Blueprint $table) {
            $table->dropColumn([
                'latitude',
                'longitude',
                'geofence_radius_m',
            ]);
        });
    }

    /**
     * Ekstrak [lat, lng] dari map_embed_url jika ditemukan.
     *
     * Pola yang didukung:
     *   ?q=<lat>,<lng>  /  &q=<lat>,<lng>
     *   !3d<lat>!2d<lng>  (Google embed: 3d=latitude, 2d=longitude)
     *
     *   @<lat>,<lng>
     *
     * @return array{float, float}|null
     */
    private static function extractCoordsFromEmbedUrl(string $url): ?array
    {
        if ($url === '') {
            return null;
        }

        // Pola Google embed: !3d<lat>!2d<lng> (3d=lat, 2d=lng).
        if (preg_match('/!3d([\-0-9.]+)!2d([\-0-9.]+)/', $url, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if (self::validCoords($lat, $lng)) {
                return [$lat, $lng];
            }
        }

        // Pola ?q= atau &q=.
        if (preg_match('/[?&]q=([\-0-9.]+),([\-0-9.]+)/', $url, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if (self::validCoords($lat, $lng)) {
                return [$lat, $lng];
            }
        }

        // Pola @lat,lng.
        if (preg_match('/@([\-0-9.]+),([\-0-9.]+)/', $url, $m)) {
            $lat = (float) $m[1];
            $lng = (float) $m[2];
            if (self::validCoords($lat, $lng)) {
                return [$lat, $lng];
            }
        }

        return null;
    }

    private static function validCoords(float $lat, float $lng): bool
    {
        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }
};
