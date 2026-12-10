<?php

namespace App\Models;

use App\Traits\HasRoomScope;
use Database\Factories\ProgramPembinaanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ProgramPembinaan extends Model
{
    /** @use HasFactory<ProgramPembinaanFactory> */
    use HasFactory, HasRoomScope, SoftDeletes;

    protected $fillable = ['nama', 'unit_id', 'pembina', 'periode_mulai', 'periode_selesai', 'deskripsi', 'status', 'target_sasaran'];

    protected $table = 'program_pembinaan';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'periode_mulai' => 'date',
        'periode_selesai' => 'date',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $program) {
            if (empty($program->id)) {
                $program->id = Str::ulid();
            }
        });
    }

    /**
     * Unit organisasi yang mengelola program ini.
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class, 'unit_id');
    }

    /**
     * Scope: hanya program dengan status tertentu.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Label yang ditampilkan pada UI untuk status.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'berjalan' => 'Berjalan',
            'selesai' => 'Selesai',
            default => ucfirst($this->status),
        };
    }

    /**
     * Cek apakah program sedang berjalan (periode saat ini antara mulai & selesai).
     */
    public function isActiveNow(): bool
    {
        $now = now()->toDateString();

        return $this->status === 'berjalan'
            && $now >= $this->periode_mulai
            && $now <= $this->periode_selesai;
    }
}
