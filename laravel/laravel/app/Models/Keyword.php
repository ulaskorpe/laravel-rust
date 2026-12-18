<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\KeywordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A tag owned by one customer. slug is derived from name and is unique
 * inside that customer. A user-created tag stays unapproved until staff
 * approves it. keywordables stores the link; this model does not need a
 * pivot model of its own.
 */
#[Fillable(['customer_id', 'name', 'slug', 'approved'])]
class Keyword extends Model
{
    public const CONTENT = 'Content';

    public const CATEGORY = 'Category';

    /** @use HasFactory<KeywordFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (self $keyword): void {
            if (trim((string) $keyword->name) !== '') {
                $keyword->slug = Str::slug($keyword->name);
            }
        });

        static::deleting(function (self $keyword): void {
            DB::table('keywordables')->where('keyword_id', $keyword->id)->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved' => 'boolean',
            'customer_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Records linked through keywordables where model is Content.
     *
     * @return BelongsToMany<Content, $this>
     */
    public function contents(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'keywordables', 'keyword_id', 'model_id')
            ->withPivot('model')
            ->wherePivot('model', self::CONTENT);
    }

    /**
     * Every keywordables row, whatever the target model is.
     *
     * @param  Builder<Keyword>  $query
     */
    public function scopeWithAttachmentsCount(Builder $query): void
    {
        $query->select('keywords.*')->addSelect([
            'attachments_count' => DB::table('keywordables')
                ->selectRaw('count(*)')
                ->whereColumn('keywordables.keyword_id', 'keywords.id'),
        ]);
    }

    /**
     * Super-admin picks a customer. Everyone else stays inside their own.
     */
    public static function customerIdFor(User $actor, ?int $requested): int
    {
        if (! $actor->isSuperAdmin()) {
            $id = $actor->tenantCustomerId();
            abort_if($id === 0, 403);

            return $id;
        }

        $id = (int) $requested;

        if (! Customer::query()->whereKey($id)->exists()) {
            throw ValidationException::withMessages([
                'customer_id' => __('The selected customer is invalid.'),
            ]);
        }

        return $id;
    }

    /**
     * Reuse the customer's tag when the slug already exists. A trashed tag
     * with that slug is restored, because the unique key still holds the row.
     *
     * @return array{keyword: self, created: bool}
     */
    public static function findOrCreateFor(User $actor, int $customerId, string $name): array
    {
        $name = trim($name);
        $slug = Str::slug($name);

        if ($name === '' || $slug === '') {
            throw ValidationException::withMessages([
                'name' => __('The tag name is not valid.'),
            ]);
        }

        $existing = static::withTrashed()
            ->where('customer_id', $customerId)
            ->where('slug', $slug)
            ->first();

        if ($existing instanceof self) {
            if ($existing->trashed()) {
                $existing->restore();
                $existing->fill([
                    'name' => $name,
                    'approved' => $actor->isStaff(),
                ])->save();

                return ['keyword' => $existing->refresh(), 'created' => true];
            }

            return ['keyword' => $existing, 'created' => false];
        }

        try {
            $keyword = static::query()->create([
                'customer_id' => $customerId,
                'name' => $name,
                'approved' => $actor->isStaff(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $keyword = static::query()
                ->where('customer_id', $customerId)
                ->where('slug', $slug)
                ->firstOrFail();

            return ['keyword' => $keyword, 'created' => false];
        }

        return ['keyword' => $keyword, 'created' => true];
    }

    public function attachContent(Content $content): void
    {
        $this->attachTo(self::CONTENT, $content->id);
    }

    public function detachContent(Content $content): void
    {
        $this->detachFrom(self::CONTENT, $content->id);
    }

    public function attachTo(string $model, int $modelId): void
    {
        $already = DB::table('keywordables')
            ->where('keyword_id', $this->id)
            ->where('model', $model)
            ->where('model_id', $modelId)
            ->exists();

        if ($already) {
            throw ValidationException::withMessages([
                'keyword_id' => __('This tag is already attached.'),
            ]);
        }

        DB::table('keywordables')->insert([
            'keyword_id' => $this->id,
            'model' => $model,
            'model_id' => $modelId,
        ]);
    }

    public function detachFrom(string $model, int $modelId): void
    {
        $deleted = DB::table('keywordables')
            ->where('keyword_id', $this->id)
            ->where('model', $model)
            ->where('model_id', $modelId)
            ->delete();

        abort_unless($deleted > 0, 404);
    }
}
