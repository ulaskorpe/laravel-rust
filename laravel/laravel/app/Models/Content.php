<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\ContentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One record of a content type. title is a single string because lang
 * already says which language this record is written in. view_until is the
 * last day the record stays visible when the content type has that property.
 */
#[Fillable([
    'title',
    'content_type_id',
    'keywords',
    'description',
    'link',
    'count',
    'view_count',
    'lang',
    'show_post',
    'website_id',
    'copied',
    'view_until',
])]
class Content extends Model
{
    /** @use HasFactory<ContentFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Content $content): void {
            $single = ContentType::query()->whereKey($content->content_type_id)->value('single');

            if ($single) {
                throw ValidationException::withMessages([
                    'content' => __('A single content record cannot be deleted.'),
                ]);
            }

            DB::table('keywordables')
                ->where('model', Keyword::CONTENT)
                ->where('model_id', $content->id)
                ->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'count' => 'integer',
            'view_count' => 'integer',
            'show_post' => 'boolean',
            'copied' => 'boolean',
            'view_until' => 'date',
        ];
    }

    /**
     * @return BelongsTo<ContentType, $this>
     */
    public function contentType(): BelongsTo
    {
        return $this->belongsTo(ContentType::class);
    }

    /**
     * @return BelongsTo<WebSite, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }

    /**
     * @return HasMany<ContentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ContentItem::class);
    }

    /**
     * Gallery images, ordered for the content form.
     *
     * @return MorphMany<Media, $this>
     */
    public function images(): MorphMany
    {
        return $this->morphMany(Media::class, 'owner', 'model', 'model_id')->orderBy('count')->orderBy('id');
    }

    /**
     * Tags linked through keywordables. The same tag cannot be stored twice.
     *
     * @return BelongsToMany<Keyword, $this>
     */
    public function keywords(): BelongsToMany
    {
        return $this->belongsToMany(Keyword::class, 'keywordables', 'model_id', 'keyword_id')
            ->withPivot('model')
            ->wherePivot('model', Keyword::CONTENT)
            ->orderBy('keywords.name');
    }
}
