<?php

namespace App\Models;

use App\Traits\HasRoomScope;
use Database\Factories\UnitOrganisasiFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class UnitOrganisasi extends Model
{
    /** @use HasFactory<UnitOrganisasiFactory> */
    use HasFactory, HasRoomScope, SoftDeletes;

    protected $fillable = ['nama', 'tipe', 'parent_id', 'urutan', 'keterangan'];

    protected $table = 'unit_organisasi';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $unit) {
            if (empty($unit->id)) {
                $unit->id = Str::ulid();
            }
        });
    }

    /**
     * Unit induk (self-referencing).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Unit turunan (children).
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan', 'asc')->orderBy('nama', 'asc');
    }

    /**
     * Program pembinaan yang terikat ke unit ini.
     */
    public function programs(): HasMany
    {
        return $this->hasMany(ProgramPembinaan::class, 'unit_id');
    }

    /**
     * Scope: hanya unit aktif (belum soft delete jika ada di masa depan).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Nama lengkap dengan indentasi berdasarkan hierarki (untuk daftar pohon).
     */
    public function getTreeNameAttribute(): string
    {
        $indent = str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $this->depth());

        return $indent.$this->nama;
    }

    /**
     * Kedalaman hierarki unit ini (root = 0).
     */
    public function depth(): int
    {
        $depth = 0;
        $parent = $this->parent;

        while ($parent) {
            $depth++;
            $parent = $parent->parent;
        }

        return $depth;
    }

    /**
     * Kelas badge untuk tipe unit (untuk UI).
     */
    public function getTipeBadgeClassAttribute(): string
    {
        return match ($this->tipe) {
            'pembina' => 'border-[var(--color-primary)] text-[var(--color-primary)]',
            'pelaksana' => 'border-[var(--color-success)] text-[var(--color-success)]',
            default => 'border-[var(--color-warning)] text-[var(--color-warning)]',
        };
    }

    /**
     * Label yang ditampilkan untuk tipe unit.
     */
    public function getTipeLabelAttribute(): string
    {
        return ucfirst($this->tipe);
    }

    /**
     * Validasi apakah unit lain adalah turunan dari unit ini (untuk deteksi siklus).
     */
    public function isAncestorOf(self $other): bool
    {
        $parent = $other->parent;

        while ($parent) {
            if ($parent->id === $this->id) {
                return true;
            }
            $parent = $parent->parent;
        }

        return false;
    }
}
