<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use App\Observers\ContentTypeObserver;
use Database\Factories\ContentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * One kind of website content, and the form used to edit a content of that kind.
 *
 * fields is an ordered list of {id, name, type, required, sort}. id is a uuid
 * shared with content items, so removing a field removes those items. name is
 * the label the editor types, such as "prologue". type is one of FIELD_TYPES.
 * slug is derived from the title and is not stored.
 */
#[ObservedBy([ContentTypeObserver::class])]
#[Fillable([
    'company_id',
    'website_id',
    'title',
    'fields',
    'single',
    'active',
    'has_keywords',
    'has_images',
    'has_seo',
    'has_lang',
    'has_view_until',
    'has_link',
    'has_count',
    'has_priority',
    'resize_array',
    'show_in_menu',
    'count',
    'icon',
    'share_sm',
])]
class ContentType extends Model
{
    /** @use HasFactory<ContentTypeFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    /**
     * Inputs a content node can use. A prologue is a node of type text whose
     * name is "prologue", not a property of the content type.
     *
     * @var list<string>
     */
    public const FIELD_TYPES = [
        'input',
        'text',
        'video',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'fields' => 'array',
            'single' => 'boolean',
            'active' => 'boolean',
            'has_keywords' => 'boolean',
            'has_images' => 'boolean',
            'has_seo' => 'boolean',
            'has_lang' => 'boolean',
            'has_view_until' => 'boolean',
            'has_link' => 'boolean',
            'has_count' => 'boolean',
            'has_priority' => 'boolean',
            'resize_array' => 'array',
            'show_in_menu' => 'boolean',
            'count' => 'integer',
            'share_sm' => 'boolean',
        ];
    }

    /**
     * @return list<array{type: string}>
     */
    public static function fieldCatalog(): array
    {
        return array_map(
            fn (string $type): array => ['type' => $type],
            self::FIELD_TYPES,
        );
    }

    /**
     * Content nodes in sort order, numbered from 1.
     *
     * @return list<array{id?: string, name: string, type: string, required: bool, sort: int}>
     */
    public function contentFields(): array
    {
        $fields = [];

        foreach ($this->fields ?? [] as $index => $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            $type = (string) ($field['type'] ?? '');

            if ($name === '' || ! in_array($type, self::FIELD_TYPES, true)) {
                continue;
            }

            $node = [
                'name' => $name,
                'type' => $type,
                'required' => (bool) ($field['required'] ?? false),
                'sort' => (int) ($field['sort'] ?? ($index + 1)),
            ];
            $id = (string) ($field['id'] ?? '');

            if (Str::isUuid($id)) {
                $node = ['id' => $id] + $node;
            }

            $fields[] = $node;
        }

        usort($fields, fn (array $left, array $right): int => $left['sort'] <=> $right['sort']);

        foreach ($fields as $index => $field) {
            $fields[$index]['sort'] = $index + 1;
        }

        return $fields;
    }

    public function slug(): string
    {
        $title = trim((string) data_get($this->title, 'tr', ''));

        if ($title === '') {
            $title = trim((string) data_get($this->title, 'en', ''));
        }

        return Str::slug($title);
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
     * @return HasMany<Content, $this>
     */
    public function contents(): HasMany
    {
        return $this->hasMany(Content::class);
    }
}
