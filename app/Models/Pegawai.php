<?php

namespace App\Models;

use App\Traits\HasRoomScope;
use Database\Factories\PegawaiFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Pegawai extends Model
{
    /** @use HasFactory<PegawaiFactory> */
    use HasFactory, HasRoomScope, SoftDeletes;

    protected $fillable = ['nama', 'nip', 'email', 'jabatan', 'divisi', 'unit_organisasi_id', 'status', 'created_by', 'updated_by', 'deleted_by'];

    protected $table = 'pegawais';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'deleted_at' => 'datetime',
        'deleted_by' => 'string',
    ];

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
     * Dapur yang diassign ke pegawai ini.
     */
    public function dapurs(): BelongsToMany
    {
        return $this->belongsToMany(Dapur::class, 'pegawai_dapur')->withTimestamps();
    }

    /**
     * Unit organisasi tempat pegawai ini bekerja.
     */
    public function unitOrganisasi(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class, 'unit_organisasi_id');
    }

    /**
     * Scope: hanya pegawai aktif.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif')->whereNull('deleted_at');
    }
}
