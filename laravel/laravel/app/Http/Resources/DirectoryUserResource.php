<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DirectoryUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'suspended' => $this->suspended?->toJSON(),
            'roles' => $this->getRoleNames()->values(),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name' => $this->company->name,
            ]),
            'customer' => $this->when(
                $this->relationLoaded('company') && $this->company?->relationLoaded('customer') && $this->company->customer,
                fn () => [
                    'id' => $this->company->customer->id,
                    'name' => $this->company->customer->name,
                ],
            ),
        ];
    }
}
