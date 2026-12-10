<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Matriks izin 4D: user × room × module × role.
 *
 * Primary key komposit (user_id, room_id, module_id, role) — Eloquent tidak
 * mendukung composite key, jadi model ini dipakai untuk insert/query saja
 * (firstOrCreate/updateOrCreate dengan seluruh atribut kunci). Jangan panggil
 * save() pada instance yang di-retrieve; gunakan query builder atau pivot
 * BelongsToMany `User::roomRoles()`.
 *
 * `module_id` adalah kode modul (string: humas, sdm, organisasi, dapur,
 * laporan, ...), bukan foreign key — repo ini belum punya tabel `modules`.
 */
class UserRoomRole extends Model
{
    use HasFactory;

    protected $table = 'user_room_roles';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['user_id', 'room_id', 'module_id', 'role', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
