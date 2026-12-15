<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Загруженный файл.
 * Модель названа Upload, чтобы не путать её с фасадом File.
 */
class Upload extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING => 'На модерации',
        self::STATUS_APPROVED => 'Одобрен',
        self::STATUS_REJECTED => 'Отклонён',
    ];

    protected $fillable = [
        'user_id', 'category_id', 'title', 'description',
        'original_name', 'path', 'mime_type', 'extension', 'size',
        'status', 'moderation_comment', 'is_public',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'size' => 'integer',
        'downloads_count' => 'integer',
    ];

    protected static function booted(): void
    {
        // Уникальный код для ссылки на файл
        static::creating(function (Upload $upload) {
            if (empty($upload->token)) {
                do {
                    $token = Str::random(16);
                } while (static::where('token', $token)->exists());
                $upload->token = $token;
            }
        });

        // При удалении записи удаляем и сам файл с диска
        static::deleting(function (Upload $upload) {
            Storage::disk('local')->delete($upload->path);
        });
    }

    /** В адресах используем token, а не id: /files/aB3dE... */
    public function getRouteKeyName(): string
    {
        return 'token';
    }

    // ---------- Связи ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    // ---------- Скоупы ----------

    /** Файлы, которые видны в общем каталоге */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED)->where('is_public', true);
    }

    // ---------- Вспомогательное ----------

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getHumanSizeAttribute(): string
    {
        return self::formatBytes($this->size);
    }

    public static function formatBytes(int $bytes): string
    {
        $units = ['Б', 'КБ', 'МБ', 'ГБ'];
        $i = 0;
        $size = $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 1) . ' ' . $units[$i];
    }
}
