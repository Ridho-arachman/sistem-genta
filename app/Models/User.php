<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    #[Hidden(['password', 'remember_token'])]
    protected $fillable = ['name', 'email', 'password', 'role', 'registered_by', 'dapur_id', 'kabupaten_kota', 'is_active', 'must_change_password', 'created_by', 'updated_by', 'deleted_by'];

    /** Peran divisi SSO yang memakai aplikasi web/desktop. */
    const DIVISI_ROLES = ['humas', 'sdm', 'organisasi', 'mitra'];

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'deleted_at' => 'datetime',
            'created_by' => 'string',
            'updated_by' => 'string',
            'deleted_by' => 'string',
            'registered_by' => 'string',
            'dapur_id' => 'string',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            if (empty($user->id)) {
                $user->id = Str::ulid();
            }
            if (auth()->check()) {
                $user->created_by = auth()->id();
                $user->updated_by = auth()->id();
                // registered_by is set in controller for consistency
                if (! $user->registered_by) {
                    $user->registered_by = auth()->id();
                }
            }
        });

        static::updating(function (self $user) {
            if (auth()->check()) {
                $user->updated_by = auth()->id();
            }
        });

        static::deleting(function (self $user) {
            // Prevent hard delete of admin users via force delete
            if ($user->isForceDeleting() && $user->isAdmin()) {
                return false;
            }
            // Set deleted_by on soft delete
            if (! $user->isForceDeleting() && auth()->check()) {
                $user->deleted_by = auth()->id();
                $user->saveQuietly();
            }
            // Detach dapur_user hanya saat hard delete: soft delete mempertahankan
            // assignment supaya restore tidak membuat pengawas kehilangan akses dapur.
            if ($user->isForceDeleting()) {
                $user->dapurs()->detach();
            }
        });
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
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

    // Dapur relationships
    public function dapur(): BelongsTo
    {
        return $this->belongsTo(Dapur::class);
    }

    public function dapurs(): BelongsToMany
    {
        return $this->belongsToMany(Dapur::class, 'dapur_user');
    }

    public function mitraDapurs(): HasMany
    {
        return $this->hasMany(Dapur::class, 'mitra_id');
    }

    // Helper to get all dapur IDs user can access
    public function getAccessibleDapurIds(): array
    {
        if ($this->isAdmin() || $this->isPimpinan()) {
            return Dapur::pluck('id')->toArray();
        }

        if ($this->isKepalaDapur()) {
            return $this->dapur_id ? [$this->dapur_id] : [];
        }

        if ($this->isPengawas()) {
            $dapurIds = $this->dapurs->pluck('id')->toArray();
            if ($this->kabupaten_kota) {
                return array_values(array_intersect($dapurIds, Dapur::query()->where('kabupaten_kota', $this->kabupaten_kota)->pluck('id')->toArray()));
            }

            return $dapurIds;
        }

        if ($this->isMitra()) {
            return Dapur::where('mitra_id', $this->id)->pluck('id')->toArray();
        }

        return [];
    }

    // Check if user can access specific dapur
    public function canAccessDapur(string $dapurId): bool
    {
        if ($this->isAdmin() || $this->isPimpinan()) {
            return true;
        }

        if ($this->isMitra()) {
            return Dapur::where('id', $dapurId)->where('mitra_id', $this->id)->exists();
        }

        return in_array($dapurId, $this->getAccessibleDapurIds());
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPengawas(): bool
    {
        return $this->role === 'pengawas';
    }

    public function isPimpinan(): bool
    {
        return $this->role === 'pimpinan';
    }

    public function isKepalaDapur(): bool
    {
        return $this->role === 'kepala_dapur';
    }

    public function isHumas(): bool
    {
        return $this->role === 'humas';
    }

    public function isSdm(): bool
    {
        return $this->role === 'sdm';
    }

    public function isOrganisasi(): bool
    {
        return $this->role === 'organisasi';
    }

    public function isMitra(): bool
    {
        return $this->role === 'mitra';
    }

    public function isDivisi(): bool
    {
        return in_array($this->role, self::DIVISI_ROLES, true);
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $roles);
    }

    /**
     * Cek izin modul (permission Spatie) untuk akses ke modul tertentu.
     * Contoh: $user->hasModulePermission('module.dapur')
     */
    public function hasModulePermission(string $permission): bool
    {
        if (! $this->exists) {
            return false;
        }

        return $this->hasPermissionTo($permission);
    }

    /**
     * Daftar izin modul yang dimiliki user (nama permission yang diawali 'module.').
     */
    public function getModulePermissions(): array
    {
        return $this->getAllPermissions()
            ->filter(fn ($p) => str_starts_with($p->name, 'module.'))
            ->pluck('name')
            ->toArray();
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    public function getStatusAttribute(): string
    {
        return $this->status_label;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->trashed()) {
            return 'Dihapus';
        }
        if (! $this->email_verified_at) {
            return 'Belum Verifikasi';
        }

        return 'Aktif';
    }

    public function getAccessDescriptionAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Semua data',
            'pengawas' => $this->dapurs->count() > 0
                ? $this->dapurs->pluck('nama')->implode(', ')
                : '-',
            'kepala_dapur' => $this->dapur_id ? 'Dapur sendiri' : '-',
            'mitra' => $this->mitraDapurs()->count() > 0 ? 'Dapur yang dielola' : '-',
            'pimpinan' => 'Dashboard & laporan',
            default => '-',
        };
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Admin',
            'pengawas' => 'Pengawas',
            'kepala_dapur' => 'Kepala Dapur',
            'pimpinan' => 'Pimpinan',
            default => ucfirst($this->role),
        };
    }

    /**
     * Cek apakah akun aktif (tidak soft delete dan is_active true).
     */
    public function isActiveAccount(): bool
    {
        return ! $this->trashed() && $this->is_active;
    }

    /**
     * Cek apakah akun wajib ganti password saat login pertama.
     */
    public function mustChangePassword(): bool
    {
        return (bool) ($this->must_change_password ?? false);
    }

    /**
     * Tandai akun sebagai wajib ganti password (digunakan saat undangan admin).
     */
    public function setMustChangePassword(bool $value = true): void
    {
        $this->must_change_password = $value;
        $this->saveQuietly();
    }

    /**
     * Reset flag wajib ganti password setelah password berhasil diubah.
     */
    public function clearMustChangePassword(): void
    {
        $this->must_change_password = false;
        $this->saveQuietly();
    }

    /**
     * Nonaktifkan akun: set is_active false, must_change_password false,
     * tanpa soft delete agar data tetap ada. Sesi akan dicabut oleh middleware.
     */
    public function deactivate(): void
    {
        $this->is_active = false;
        $this->must_change_password = false;
        $this->saveQuietly();
    }

    // ==================== ROOM CONTEXT (SSO Multi-Tenant) ====================

    public function activeRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'active_room_id');
    }

    public function roomRoles(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'user_room_roles', 'user_id', 'room_id')
            ->withPivot('module_id', 'role', 'is_active')
            ->withTimestamps();
    }

    public function hasAccessToRoom(string $roomId): bool
    {
        return $this->roomRoles()
            ->where('rooms.id', $roomId)
            ->where('user_room_roles.is_active', true)
            ->exists();
    }

    /**
     * Superadmin = role user `admin`, atau punya baris user_room_roles aktif
     * dengan role `superadmin`. `superadmin` ada di enum role matriks 4D
     * (issue #79), bukan di kolom users.role.
     */
    public function isSuperadmin(): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        return $this->roomRoles()
            ->where('user_room_roles.role', 'superadmin')
            ->where('user_room_roles.is_active', true)
            ->exists();
    }

    public function availableRooms(): Collection
    {
        return $this->roomRoles()
            ->where('user_room_roles.is_active', true)
            ->where('rooms.is_active', true)
            ->get();
    }

    public function availableRoomsWithModules(): Collection
    {
        return $this->roomRoles()
            ->where('user_room_roles.is_active', true)
            ->where('rooms.is_active', true)
            ->get()
            ->groupBy('id')
            ->map(function ($rooms) {
                $room = $rooms->first();

                return [
                    'room' => $room,
                    'modules' => $rooms->pluck('pivot.module_id', 'pivot.role')->toArray(),
                ];
            })
            ->values();
    }

    public function canInRoom(string $module, string $role, ?string $roomId = null): bool
    {
        $roomId = $roomId ?? $this->active_room_id;

        if (! $roomId) {
            return false;
        }

        $allowedRoles = ['viewer', 'editor', 'admin_unit', 'superadmin'];
        $roleIndex = array_search($role, $allowedRoles);
        if ($roleIndex === false) {
            return false;
        }

        return $this->roomRoles()
            ->where('rooms.id', $roomId)
            ->where('user_room_roles.module_id', $module)
            ->where('user_room_roles.is_active', true)
            ->where(function ($query) use ($allowedRoles, $roleIndex) {
                foreach ($allowedRoles as $i => $r) {
                    if ($i >= $roleIndex) {
                        $query->orWhere('user_room_roles.role', $r);
                    }
                }
            })
            ->exists();
    }

    public function setActiveRoom(string $roomId): bool
    {
        if (! $this->hasAccessToRoom($roomId)) {
            return false;
        }

        $this->active_room_id = $roomId;
        $this->saveQuietly();

        return true;
    }

    public function getActiveRoomAttribute(): ?Room
    {
        return $this->getRelationValue('activeRoom');
    }
}
