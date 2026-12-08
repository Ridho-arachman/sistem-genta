<?php

namespace App\Models;

use Database\Factories\PegawaiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Pegawai extends Model
{
    /** @use HasFactory<PegawaiFactory> */
    use HasFactory, SoftDeletes;

    protected $casts = [
        'tanggal_masuk' => 'date',
        'deleted_at' => 'datetime',
        'deleted_by' => 'string',
    ];

    protected $fillable = [
        'nama',
        'nip',
        'jabatan',
        'unit',
        'status_kepegawaian',
        'email',
        'telepon',
        'tanggal_masuk',
        'foto',
        'user_id',
        'updated_by',
        'deleted_by',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $pegawai) {
            if (empty($pegawai->id)) {
                $pegawai->id = Str::ulid();
            }
        });

        static::deleting(function (self $pegawai) {
            if (! $pegawai->isForceDeleting() && auth()->check()) {
                $pegawai->deleted_by = auth()->id();
                $pegawai->saveQuietly();
            }
        });
    }

    /**
     * User yang terkait dengan pegawai ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Hanya pegawai yang masih aktif (belum soft delete).
     */
    public function scopeAktif($query)
    {
        return $query->whereNull('deleted_at');
    }
}
