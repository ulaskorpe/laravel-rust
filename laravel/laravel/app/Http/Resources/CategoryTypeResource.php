<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'active' => (bool) $this->active,
            'languages' => $this->languageCodes(),
            'categories_count' => (int) ($this->categories_count ?? 0),
            'created_at' => $this->created_at?->toJSON(),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer === null ? null : [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
            'company' => $this->whenLoaded('company', fn () => $this->company === null ? null : [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ]),
            'website' => $this->whenLoaded('website', fn () => $this->website === null ? null : [
                'id' => $this->website->id,
                'domain' => $this->website->domain,
                'languages' => $this->website->languages ?? [],
            ]),
        ];
    }
}
