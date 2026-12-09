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
        'published_at' => 'datetime',
        'deleted_at' => 'datetime',
        'deleted_by' => 'string',
    ];

    protected $fillable = [
        'judul',
        'slug',
        'ringkasan',
        'isi',
        'gambar',
        'status',
        'published_at',
        'author_id',
        'updated_by',
        'deleted_by',
    ];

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
            if (empty($berita->slug) && ! empty($berita->judul)) {
                $berita->slug = $berita->generateUniqueSlug($berita->judul);
            }
        });

        static::updating(function (self $berita) {
            if ($berita->isDirty('judul') && empty($berita->getOriginal('slug'))) {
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
     * Penulis berita.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Hanya berita yang sudah dipublikasikan.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Berita draft (belum dipublikasikan).
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * Generate slug unik dari judul, dengan sufiks duplikasi jika perlu.
     */
    protected function generateUniqueSlug(string $title): string
    {
        $slug = Str::slug($title);

        if (static::where('slug', $slug)->doesntExist()) {
            return $slug;
        }

        $suffix = 2;
        while (static::where('slug', "{$slug}-{$suffix}")->exists()) {
            $suffix++;
        }

        return "{$slug}-{$suffix}";
    }
}
