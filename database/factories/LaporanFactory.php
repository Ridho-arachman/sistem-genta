<?php

namespace Database\Factories;

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Laporan>
 */
class LaporanFactory extends Factory
{
    protected $model = Laporan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $location = fake()->randomElement([
            ['lat' => -6.1352, 'lng' => 106.1568],
            ['lat' => -6.3020, 'lng' => 106.7140],
            ['lat' => -6.0190, 'lng' => 106.0540],
        ]);

        return [
            'dapur_id' => Dapur::factory(),
            'status' => LaporanStatus::Diperiksa->value,
            'catatan' => fake()->randomElement([
                'Area masak bersih dan sanitasi sesuai standar.',
                'Ditemukan tumpahan minyak di dekat kompor, sudah dibersihkan saat inspeksi.',
                'Beberapa wadah bahan belum diberi tanggal kadaluarsa.',
                'Peralatan masak perlu diganti karena kondisinya sudah aus.',
            ]),
            'selfie_photo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            'latitude' => $location['lat'],
            'longitude' => $location['lng'],
            'address' => fake('id_ID')->address(),
            'kebersihan_sanitasi' => HasilIndikator::SesuaiStandar->value,
            'penyimpanan_bahan' => HasilIndikator::SesuaiStandar->value,
            'proses_pengolahan' => HasilIndikator::SesuaiStandar->value,
            'distribusi_makanan' => HasilIndikator::SesuaiStandar->value,
            'peralatan_fasilitas' => HasilIndikator::SesuaiStandar->value,
            'created_by' => User::factory()->pengawas(),
            'room_id' => Room::ensureDefaultId(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Laporan $laporan): void {
            $laporan->updated_by ??= $laporan->created_by;
        });
    }

    public function diperiksa(): static
    {
        return $this->state(fn (array $attributes) => $this->hasil(LaporanStatus::Diperiksa));
    }

    public function temuan(): static
    {
        return $this->state(fn (array $attributes) => $this->hasil(LaporanStatus::Temuan));
    }

    public function tindakLanjut(): static
    {
        return $this->state(fn (array $attributes) => $this->hasil(LaporanStatus::TindakLanjut));
    }

    public function selesai(): static
    {
        return $this->state(fn (array $attributes) => $this->hasil(LaporanStatus::Selesai));
    }

    /**
     * @return array<string, string>
     */
    private function hasil(LaporanStatus $status): array
    {
        $sesuai = HasilIndikator::SesuaiStandar->value;
        $perbaikan = HasilIndikator::PerluPerbaikan->value;
        $kritis = HasilIndikator::TemuanKritis->value;

        return match ($status) {
            LaporanStatus::Temuan => [
                'status' => $status->value,
                'kebersihan_sanitasi' => $kritis,
                'penyimpanan_bahan' => $sesuai,
                'proses_pengolahan' => $sesuai,
                'distribusi_makanan' => $sesuai,
                'peralatan_fasilitas' => $sesuai,
            ],
            LaporanStatus::TindakLanjut => [
                'status' => $status->value,
                'kebersihan_sanitasi' => $sesuai,
                'penyimpanan_bahan' => $perbaikan,
                'proses_pengolahan' => $sesuai,
                'distribusi_makanan' => $perbaikan,
                'peralatan_fasilitas' => $sesuai,
            ],
            default => [
                'status' => $status->value,
                'kebersihan_sanitasi' => $sesuai,
                'penyimpanan_bahan' => $sesuai,
                'proses_pengolahan' => $sesuai,
                'distribusi_makanan' => $sesuai,
                'peralatan_fasilitas' => $sesuai,
            ],
        };
    }
}
