<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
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
            'companies_count' => $this->companies_count,
            'users_count' => $this->users_count,
        ];
    }
}
