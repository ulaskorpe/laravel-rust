<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'suspended' => $this->suspended?->toJSON(),
            'created_at' => $this->created_at?->toJSON(),
            'users_count' => $this->users_count,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'suspended' => $this->customer->suspended?->toJSON(),
            ]),
        ];
    }
}
