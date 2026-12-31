<?php

namespace App\Services;

use App\Models\Dapur;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class GeofenceService
{
    private const EARTH_RADIUS_M = 6_371_000;

    /**
     * Hitung jarak Haversine antara dua titik (meter).
     *
     * @param  float  $lat1  Latitude titik 1
     * @param  float  $lng1  Longitude titik 1
     * @param  float  $lat2  Latitude titik 2
     * @param  float  $lng2  Longitude titik 2
     * @return float Jarak dalam meter
     */
    public function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1 = deg2rad($lat1);
        $lng1 = deg2rad($lng1);
        $lat2 = deg2rad($lat2);
        $lng2 = deg2rad($lng2);

        $dLat = $lat2 - $lat1;
        $dLng = $lng2 - $lng1;

        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (float) (self::EARTH_RADIUS_M * $c);
    }

    /**
     * Validasi sinyal GPS bersama (rentang, accuracy, umur timestamp, future skew, mock).
     *
     * @throws ValidationException dengan pesan bahasa Indonesia saat gagal.
     */
    public function validateGpsSignal(float $accuracy, string $capturedAt, bool $isMock): void
    {
        $maxAccuracy = (float) config('geotag.max_accuracy_m');
        $maxAge = (int) config('geotag.max_age_seconds');
        $futureSkew = (int) config('geotag.future_skew_seconds');

        if ($isMock) {
            throw ValidationException::withMessages([
                'is_mock_location' => 'Terdeteksi lokasi palsu (mock location). Matikan aplikasi pemalsu GPS lalu coba lagi.',
            ]);
        }

        if ($accuracy < 0) {
            throw ValidationException::withMessages([
                'gps_accuracy' => 'Akurasi GPS tidak boleh negatif.',
            ]);
        }

        if ($accuracy > $maxAccuracy) {
            throw ValidationException::withMessages([
                'gps_accuracy' => sprintf(
                    'Akurasi GPS terlalu rendah (%d m), maksimal %d m. Cari area terbuka lalu coba lagi.',
                    (int) round($accuracy),
                    (int) round($maxAccuracy)
                ),
            ]);
        }

        $captured = Carbon::parse($capturedAt);
        $now = now();

        // Masa depan di luar toleransi skew.
        if ($captured->gt($now->copy()->addSeconds($futureSkew))) {
            throw ValidationException::withMessages([
                'gps_captured_at' => 'Waktu pengambilan GPS berada di masa depan. Periksa waktu perangkat lalu coba lagi.',
            ]);
        }

        // Terlalu basi (bandingkan timestamp unix untuk akurasi).
        if ($now->timestamp - $captured->timestamp > $maxAge) {
            throw ValidationException::withMessages([
                'gps_captured_at' => 'Data GPS terlalu basi. Ambil ulang lokasi dari kamera lalu coba lagi.',
            ]);
        }
    }

    /**
     * Validasi geofence dapur: dapur harus punya koordinat, titik klien harus di dalam radius.
     *
     * @return float Jarak dari titik klien ke dapur (meter).
     *
     * @throws ValidationException dengan pesan bahasa Indonesia saat gagal.
     */
    public function validateGeofence(Dapur $dapur, float $lat, float $lng): float
    {
        if ($dapur->latitude === null || $dapur->longitude === null) {
            throw ValidationException::withMessages([
                'latitude' => 'Lokasi dapur belum dikonfigurasi. Hubungi admin.',
                'longitude' => 'Lokasi dapur belum dikonfigurasi. Hubungi admin.',
            ]);
        }

        $radius = (int) ($dapur->geofence_radius_m ?? config('geotag.default_radius_m'));
        $distance = $this->haversine($lat, $lng, (float) $dapur->latitude, (float) $dapur->longitude);

        if ($distance > $radius) {
            throw ValidationException::withMessages([
                'latitude' => sprintf(
                    'Anda berada di luar radius dapur (%d m > %d m). Masuk ke area dapur lalu coba lagi.',
                    (int) round($distance),
                    $radius
                ),
                'longitude' => sprintf(
                    'Anda berada di luar radius dapur (%d m > %d m). Masuk ke area dapur lalu coba lagi.',
                    (int) round($distance),
                    $radius
                ),
            ]);
        }

        return $distance;
    }
}
