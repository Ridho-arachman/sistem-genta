<?php

namespace App\Models;

use App\Traits\HasRoomScope;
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
    use HasFactory, HasRoomScope, SoftDeletes;

    protected $casts = [
        'deleted_at' => 'datetime',
        'deleted_by' => 'string',
        'published_at' => 'datetime',
    ];

    protected $fillable = ['judul', 'slug', 'ringkasan', 'isi', 'gambar', 'status', 'published_at', 'author_id', 'created_by', 'updated_by', 'deleted_by'];

    protected $keyType = 'string';

    public $incrementing = false;

    protected static function booted(): void
    {
        static::creating(function (self $berita) {
            if (empty($berita->id)) {
                $berita->id = Str::ulid();
            }
            if (empty($berita->slug) && ! empty($berita->judul)) {
                $berita->slug = $berita->generateUniqueSlug($berita->judul);
            }
        });

        static::deleting(function (self $berita) {
            if (! $berita->isForceDeleting() && auth()->check()) {
                $berita->deleted_by = auth()->id();
                $berita->saveQuietly();
            }
        });
    }

    /**
     * Author (pembuat) berita.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Scope: hanya berita yang sudah dipublikasikan.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope: hanya berita draft.
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * Generate slug unik dari judul, dengan sufiks jika duplikat.
     */
    protected function generateUniqueSlug(string $title): string
    {
        $slug = Str::slug($title);

        if (static::where('slug', $slug)->doesntExist()) {
            return $slug;
        }

        $suffix = 1;
        $originalSlug = $slug;
        while (static::where('slug', $slug)->exists()) {
            $slug = $originalSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
