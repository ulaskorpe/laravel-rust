<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Observers\CategoryObserver;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One node in a category tree. Access comes from categoryType, not from
 * columns on this row. parent_id 0 is a root. The tree can go as deep as needed.
 * count is the order among siblings. product_count is how many records use the node.
 */
#[ObservedBy([CategoryObserver::class])]
#[Fillable([
    'category_type_id',
    'name',
    'icon',
    'active',
    'description',
    'count',
    'parent_id',
    'product_count',
])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Category $category): void {
            DB::table('keywordables')
                ->where('model', Keyword::CATEGORY)
                ->where('model_id', $category->id)
                ->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'slug' => 'array',
            'active' => 'boolean',
            'count' => 'integer',
            'parent_id' => 'integer',
            'product_count' => 'integer',
            'category_type_id' => 'integer',
            'icon' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CategoryType, $this>
     */
    public function categoryType(): BelongsTo
    {
        return $this->belongsTo(CategoryType::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('count')->orderBy('id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function iconMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'icon');
    }

    /**
     * Gallery for this category. The first image, by count, is the icon.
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
            ->wherePivot('model', Keyword::CATEGORY)
            ->orderBy('keywords.name');
    }

    /**
     * Ancestors from the root down to this category.
     *
     * @return Collection<int, self>
     */
    public function parentTree(): Collection
    {
        $tree = collect();
        $current = $this;
        $guard = 0;
        $seen = [];

        while ($current instanceof self && $guard < 64 && ! isset($seen[$current->id])) {
            $seen[$current->id] = true;
            $tree->prepend($current);
            $parentId = (int) $current->parent_id;

            if ($parentId <= 0) {
                break;
            }

            $current = self::query()->find($parentId);
            $guard++;
        }

        return $tree;
    }
}
