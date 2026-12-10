<?php

namespace App\Models;

use App\Traits\HasRoomScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PegawaiDapur extends Model
{
    use HasFactory, HasRoomScope;

    protected $table = 'pegawai_dapur';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['pegawai_id', 'dapur_id', 'created_by', 'updated_by'];

    protected $casts = [
        'created_by' => 'string',
        'updated_by' => 'string',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $pegawaiDapur) {
            if (empty($pegawaiDapur->id)) {
                $pegawaiDapur->id = Str::ulid();
            }
        });
    }

    /**
     * Pegawai yang diassign ke dapur.
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Dapur tempat pegawai diassign.
     */
    public function dapur(): BelongsTo
    {
        return $this->belongsTo(Dapur::class, 'dapur_id');
    }
}
