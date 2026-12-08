<?php

namespace App\Models;

use Database\Factories\BeritaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Berita extends Model
{
    /** @use HasFactory<BeritaFactory> */
    use HasFactory, SoftDeletes;

    protected $casts = [
        'deleted_at' => 'datetime',
        'deleted_by' => 'string',
    ];

    protected $fillable = ['judul', 'konten', 'status', 'created_by', 'updated_by', 'deleted_by'];

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $berita) {
            if (empty($berita->id)) {
                $berita->id = Str::ulid();
            }
            if (empty($berita->status)) {
                $berita->status = 'draft';
            }
        });

        static::deleting(function (self $berita) {
            if (! $berita->isForceDeleting() && auth()->check()) {
                $berita->deleted_by = auth()->id();
                $berita->saveQuietly();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }
}
