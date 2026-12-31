<?php

namespace App\Models;

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use Database\Factories\LaporanFactory;
use Illuminate\Database\Eloquent\Factories;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** @use HasFactory<LaporanFactory> */
class Laporan extends Model
{
    use Factories\HasFactory;

    protected $fillable = [
        'dapur_id',
        'status',
        'catatan',
        'selfie_photo',
        'latitude',
        'longitude',
        'address',
        'gps_accuracy_m',
        'gps_captured_at',
        'is_mock_location',
        'distance_m',
        'photo_hash',
        'kebersihan_sanitasi',
        'penyimpanan_bahan',
        'proses_pengolahan',
        'distribusi_makanan',
        'peralatan_fasilitas',
        'created_by',
        'updated_by',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'gps_accuracy_m' => 'float',
        'gps_captured_at' => 'datetime',
        'is_mock_location' => 'boolean',
        'distance_m' => 'float',
        'photo_hash' => 'string',
        'address' => 'string',
        'status' => LaporanStatus::class,
        'kebersihan_sanitasi' => HasilIndikator::class,
        'penyimpanan_bahan' => HasilIndikator::class,
        'proses_pengolahan' => HasilIndikator::class,
        'distribusi_makanan' => HasilIndikator::class,
        'peralatan_fasilitas' => HasilIndikator::class,
        'created_by' => 'string',
        'updated_by' => 'string',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $laporan) {
            if (empty($laporan->id)) {
                $laporan->id = Str::ulid();
            }
        });
    }

    public function dapur(): BelongsTo
    {
        return $this->belongsTo(Dapur::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Hitung status laporan dari 5 hasil indikator.
     *
     * - Ada temuan kritis   -> temuan
     * - Ada perlu perbaikan -> tindak lanjut
     * - Semua sesuai standar -> diperiksa
     */
    public static function statusFromHasil(array $hasil): LaporanStatus
    {
        foreach ($hasil as $nilai) {
            if ($nilai === HasilIndikator::TemuanKritis->value) {
                return LaporanStatus::Temuan;
            }
        }

        foreach ($hasil as $nilai) {
            if ($nilai === HasilIndikator::PerluPerbaikan->value) {
                return LaporanStatus::TindakLanjut;
            }
        }

        return LaporanStatus::Diperiksa;
    }

    /**
     * Ambil 5 pasangan [indikator => nilai hasil] untuk tampilan detail.
     */
    public function hasilIndikator(): array
    {
        return [
            'Kebersihan dan sanitasi' => $this->kebersihan_sanitasi?->value,
            'Penyimpanan bahan' => $this->penyimpanan_bahan?->value,
            'Proses pengolahan' => $this->proses_pengolahan?->value,
            'Distribusi makanan' => $this->distribusi_makanan?->value,
            'Peralatan dan fasilitas' => $this->peralatan_fasilitas?->value,
        ];
    }
}
