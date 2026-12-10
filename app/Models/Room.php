<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['kode', 'nama', 'tipe', 'parent_id', 'is_active', 'created_by', 'updated_by', 'deleted_by'];

    protected $casts = [
        'is_active' => 'boolean',
        'parent_id' => 'string',
        'created_by' => 'string',
        'updated_by' => 'string',
        'deleted_by' => 'string',
        'deleted_at' => 'datetime',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $room) {
            if (empty($room->id)) {
                $room->id = Str::ulid();
            }
            if (auth()->check()) {
                $room->created_by = auth()->id();
                $room->updated_by = auth()->id();
            }
        });

        static::updating(function (self $room) {
            if (auth()->check()) {
                $room->updated_by = auth()->id();
            }
        });

        static::deleting(function (self $room) {
            if (! $room->isForceDeleting() && auth()->check()) {
                $room->deleted_by = auth()->id();
                $room->saveQuietly();
            }
        });
    }

    // Relasi hirarki
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Room::class, 'parent_id');
    }

    // Relasi user melalui user_room_roles
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_room_roles', 'room_id', 'user_id')
            ->withPivot('module_id', 'role', 'is_active')
            ->withTimestamps();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    // Scopes
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByKode(Builder $query, string $kode): Builder
    {
        return $query->where('kode', $kode);
    }

    /**
     * Room default untuk factory/seeder: unit-mbg kalau ada, kalau tidak room
     * aktif pertama. Kalau belum ada room sama sekali, unit-mbg dibuat supaya
     * data factory tidak berisi room_id null (tak terlihat oleh RoomScope).
     */
    public static function ensureDefaultId(): string
    {
        $existing = static::query()->where('kode', 'unit-mbg')->value('id')
            ?? static::query()->where('is_active', true)->orderBy('created_at')->value('id');

        if ($existing) {
            return $existing;
        }

        return static::create([
            'kode' => 'unit-mbg',
            'nama' => 'Unit MBG Banten',
            'tipe' => 'unit_usaha',
            'is_active' => true,
        ])->id;
    }

    // Method
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function getFullPathAttribute(): ?string
    {
        $path = [$this->nama];
        $current = $this;

        while ($current->parent) {
            $current = $current->parent;
            array_unshift($path, $current->nama);
        }

        return implode(' > ', $path);
    }

    public function getTipeLabelAttribute(): string
    {
        return match ($this->tipe) {
            'unit_usaha' => 'Unit Usaha',
            'cabang' => 'Cabang',
            'departemen' => 'Departemen',
            default => ucfirst($this->tipe),
        };
    }
}
