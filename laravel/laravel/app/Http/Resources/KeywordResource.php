<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KeywordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'approved' => (bool) $this->approved,
            'customer_id' => (int) $this->customer_id,
            'attachments_count' => (int) ($this->attachments_count ?? 0),
            'created_at' => $this->created_at?->toJSON(),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
        ];
    }
}
