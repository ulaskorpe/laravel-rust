<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->labels($this->name),
            'slug' => $this->labels($this->slug),
            'icon' => $this->icon,
            'icon_url' => $this->whenLoaded('iconMedia', fn () => $this->iconMedia?->publicUrl()),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image): array => [
                'id' => $image->id,
                'url' => $image->publicUrl(),
                'count' => (int) $image->count,
            ])->values()),
            'tags' => $this->whenLoaded('keywords', fn () => $this->keywords->map(fn ($keyword): array => [
                'id' => $keyword->id,
                'name' => $keyword->name,
                'approved' => (bool) $keyword->approved,
            ])->values()),
            'active' => (bool) $this->active,
            'description' => $this->description,
            'count' => (int) $this->count,
            'parent_id' => (int) $this->parent_id,
            'product_count' => (int) $this->product_count,
            'children_count' => (int) ($this->children_count ?? 0),
            'category_type_id' => $this->category_type_id,
            'parent' => $this->when(
                $this->relationLoaded('parent') && $this->parent !== null,
                fn () => [
                    'id' => $this->parent->id,
                    'name' => $this->labels($this->parent->name),
                ],
            ),
            'category_type' => $this->whenLoaded('categoryType', function () {
                $type = $this->categoryType;

                return [
                    'id' => $type->id,
                    'name' => $type->name,
                    'active' => (bool) $type->active,
                    'languages' => $type->languageCodes(),
                    'customer' => $type->relationLoaded('customer') && $type->customer !== null ? [
                        'id' => $type->customer->id,
                        'name' => $type->customer->name,
                    ] : null,
                    'company' => $type->relationLoaded('company') && $type->company !== null ? [
                        'id' => $type->company->id,
                        'name' => $type->company->name,
                    ] : null,
                    'website' => $type->relationLoaded('website') && $type->website !== null ? [
                        'id' => $type->website->id,
                        'domain' => $type->website->domain,
                        'languages' => $type->website->languages ?? [],
                    ] : null,
                ];
            }),
        ];
    }

    /**
     * @return array{tr: string, en: string}
     */
    private function labels(mixed $value): array
    {
        return [
            'tr' => (string) data_get($value, 'tr', ''),
            'en' => (string) data_get($value, 'en', ''),
        ];
    }
}
