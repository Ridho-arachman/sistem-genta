<?php

namespace App\Models;

use Database\Factories\OrganisasiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Organisasi extends Model
{
    /** @use HasFactory<OrganisasiFactory> */
    use HasFactory;

    protected $fillable = ['nama', 'singkatan', 'deskripsi', 'created_by', 'updated_by'];

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $organisasi) {
            if (empty($organisasi->id)) {
                $organisasi->id = Str::ulid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
