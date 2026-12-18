<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\CategoryTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The identity and access card of a category tree.
 *
 * customer, company and website say who owns the tree and who may open it.
 * name is the label of the type, such as "product categories". active turns
 * every category of this type on or off together.
 */
#[Fillable(['customer_id', 'company_id', 'website_id', 'name', 'active'])]
class CategoryType extends Model
{
    /** @use HasFactory<CategoryTypeFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    protected static function booted(): void
    {
        static::updated(function (self $type): void {
            if (! $type->wasChanged('active')) {
                return;
            }

            Category::query()
                ->where('category_type_id', $type->id)
                ->update([
                    'active' => $type->active,
                    'updated_at' => now(),
                ]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'customer_id' => 'integer',
            'company_id' => 'integer',
            'website_id' => 'integer',
        ];
    }

    /**
     * Lowercase language codes the website of this type accepts.
     *
     * @return list<string>
     */
    public function languageCodes(): array
    {
        $this->loadMissing('website');

        return $this->website?->languageCodes() ?? ['tr', 'en'];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<WebSite, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }
}
