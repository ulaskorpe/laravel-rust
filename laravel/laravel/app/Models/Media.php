<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_id',
    'website_id',
    'customer_id',
    'model',
    'model_id',
    'count',
    'path',
    'size',
])]
class Media extends Model
{
    use RecordsActivity;

    public const CONTENT = 'Content';

    public const CATEGORY = 'Category';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'model_id' => 'integer',
            'count' => 'integer',
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Media $media): void {
            $media->deleteFiles();
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<WebSite, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Content or Category that owns this file. Empty for a website logo or banner.
     */
    public function owner(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'model', 'model_id');
    }

    public function publicUrl(): ?string
    {
        $path = $this->filePath();

        if ($path === null) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public function showUrl(?string $thumb = null): string
    {
        $url = '/media/'.$this->id;

        if ($thumb === null || $thumb === '') {
            return $url;
        }

        return $url.'?thumb='.rawurlencode($thumb);
    }

    public function filename(): string
    {
        return is_string($this->path) && $this->path !== '' ? basename($this->path) : '';
    }

    /**
     * Original file, or {thumb}_{filename} when that file exists.
     */
    public function filePath(?string $thumb = null): ?string
    {
        $original = is_string($this->path) && $this->path !== '' ? $this->path : null;

        if ($original === null || $thumb === null || $thumb === '') {
            return $original;
        }

        if (! preg_match('/^[a-z0-9_-]+$/', $thumb)) {
            return $original;
        }

        $candidate = dirname($original).'/'.$thumb.'_'.basename($original);

        if (is_file(Storage::disk('public')->path($candidate))) {
            return $candidate;
        }

        return $original;
    }

    public function pathIsShared(): bool
    {
        if (! is_string($this->path) || $this->path === '') {
            return false;
        }

        return static::query()
            ->where('path', $this->path)
            ->whereKeyNot($this->id)
            ->exists();
    }

    public function deleteFiles(): void
    {
        if (! is_string($this->path) || $this->path === '' || $this->pathIsShared()) {
            return;
        }

        $directory = Storage::disk('public')->path(dirname($this->path));
        $filename = basename($this->path);

        if (is_dir($directory)) {
            foreach (scandir($directory) ?: [] as $file) {
                $absolute = $directory.'/'.$file;

                if ($file !== $filename && str_ends_with($file, '_'.$filename) && is_file($absolute)) {
                    unlink($absolute);
                }
            }
        }

        $original = Storage::disk('public')->path($this->path);

        if (is_file($original)) {
            unlink($original);
        }
    }
}
