<?php

namespace Database\Factories;

use App\Models\Dapur;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dapur>
 */
class DapurFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $kabupatenKota = fake()->randomElement(config('banten.kabupaten_kota'));
        $kecamatan = fake()->randomElement(config('banten.kecamatan')[$kabupatenKota]);

        // Koordinat pusat Banten (dekati Serang) untuk validasi geofence di tes.
        return [
            'nama' => fake('id_ID')->company().' '.fake()->randomElement(['Pusat', 'Utama', 'Cabang', 'Satuan']),
            'alamat' => fake('id_ID')->address(),
            'kecamatan' => $kecamatan,
            'kabupaten_kota' => $kabupatenKota,
            'provinsi' => config('banten.provinsi'),
            'latitude' => -6.1352,
            'longitude' => 106.1568,
            'geofence_radius_m' => 150,
        ];
    }
}
