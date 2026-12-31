<?php

namespace Database\Seeders;

use App\Models\Dapur;
use Illuminate\Database\Seeder;

class DapurSeeder extends Seeder
{
    /**
     * @return array<int, array<string, string>>
     */
    private function dapurs(): array
    {
        return [
            [
                'nama' => 'Dapur Umum Kota Serang',
                'alamat' => 'Jl. Raya Kasemen No. 12, Kasemen, Kota Serang',
                'kecamatan' => 'Kasemen',
                'kabupaten_kota' => 'Kota Serang',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.1352,106.1568&output=embed',
                'latitude' => -6.1352,
                'longitude' => 106.1568,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Pangan Curug',
                'alamat' => 'Jl. Raya Curug No. 45, Curug, Kota Serang',
                'kecamatan' => 'Curug',
                'kabupaten_kota' => 'Kota Serang',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.1200,106.1800&output=embed',
                'latitude' => -6.1200,
                'longitude' => 106.1800,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Bersama Taktakan',
                'alamat' => 'Jl. Raya Taktakan No. 8, Taktakan, Kota Serang',
                'kecamatan' => 'Taktakan',
                'kabupaten_kota' => 'Kota Serang',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.1500,106.1200&output=embed',
                'latitude' => -6.1500,
                'longitude' => 106.1200,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Pangan Cikande',
                'alamat' => 'Jl. Raya Cikande No. 45, Cikande, Kabupaten Serang',
                'kecamatan' => 'Cikande',
                'kabupaten_kota' => 'Kabupaten Serang',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.1600,106.2800&output=embed',
                'latitude' => -6.1600,
                'longitude' => 106.2800,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Umum Baros',
                'alamat' => 'Jl. Raya Baros No. 21, Baros, Kabupaten Serang',
                'kecamatan' => 'Baros',
                'kabupaten_kota' => 'Kabupaten Serang',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.1800,106.2500&output=embed',
                'latitude' => -6.1800,
                'longitude' => 106.2500,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Bersama Kragilan',
                'alamat' => 'Jl. Raya Kragilan No. 33, Kragilan, Kabupaten Serang',
                'kecamatan' => 'Kragilan',
                'kabupaten_kota' => 'Kabupaten Serang',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.1900,106.2200&output=embed',
                'latitude' => -6.1900,
                'longitude' => 106.2200,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Umum Cilegon',
                'alamat' => 'Jl. Raya Cilegon No. 56, Cilegon, Kota Cilegon',
                'kecamatan' => 'Cilegon',
                'kabupaten_kota' => 'Kota Cilegon',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.0190,106.0540&output=embed',
                'latitude' => -6.0190,
                'longitude' => 106.0540,
                'geofence_radius_m' => 150,
            ],
            [
                'nama' => 'Dapur Pangan Ciwandan',
                'alamat' => 'Jl. Raya Ciwandan No. 9, Ciwandan, Kota Cilegon',
                'kecamatan' => 'Ciwandan',
                'kabupaten_kota' => 'Kota Cilegon',
                'map_embed_url' => 'https://maps.google.com/maps?q=-6.0300,106.0700&output=embed',
                'latitude' => -6.0300,
                'longitude' => 106.0700,
                'geofence_radius_m' => 150,
            ],
        ];
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Dapur::query()->exists()) {
            return;
        }

        foreach ($this->dapurs() as $dapur) {
            Dapur::query()->create(array_merge($dapur, [
                'provinsi' => config('banten.provinsi'),
            ]));
        }
    }
}
