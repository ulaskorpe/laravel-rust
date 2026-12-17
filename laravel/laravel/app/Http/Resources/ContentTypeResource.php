<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContentTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => [
                'tr' => (string) data_get($this->title, 'tr', ''),
                'en' => (string) data_get($this->title, 'en', ''),
            ],
            'slug' => $this->slug(),
            'fields' => $this->contentFields(),
            'single' => (bool) $this->single,
            'active' => (bool) $this->active,
            'has_keywords' => (bool) $this->has_keywords,
            'has_images' => (bool) $this->has_images,
            'has_seo' => (bool) $this->has_seo,
            'has_lang' => (bool) $this->has_lang,
            'has_view_until' => (bool) $this->has_view_until,
            'has_link' => (bool) $this->has_link,
            'has_count' => (bool) $this->has_count,
            'has_priority' => (bool) $this->has_priority,
            'contents_count' => (int) ($this->contents_count ?? 0),
            'resize_array' => $this->has_images ? ($this->resize_array ?? []) : null,
            'show_in_menu' => (bool) $this->show_in_menu,
            'count' => $this->show_in_menu ? $this->count : null,
            'icon' => $this->show_in_menu ? $this->icon : null,
            'share_sm' => (bool) $this->share_sm,
            'created_at' => $this->created_at?->toJSON(),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ]),
            'website' => $this->whenLoaded('website', fn () => [
                'id' => $this->website->id,
                'domain' => $this->website->domain,
            ]),
            'customer' => $this->when(
                $this->relationLoaded('company') && $this->company?->relationLoaded('customer') && $this->company->customer !== null,
                fn () => [
                    'id' => $this->company->customer->id,
                    'name' => $this->company->customer->name,
                ],
            ),
        ];
    }
}
