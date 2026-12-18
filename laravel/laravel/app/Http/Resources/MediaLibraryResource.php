<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaLibraryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $website = $this->relationLoaded('website') ? $this->website : null;
        $company = $website?->relationLoaded('company') ? $website->company : null;
        $customer = $this->relationLoaded('customer')
            ? $this->customer
            : ($company?->relationLoaded('customer') ? $company->customer : null);

        return [
            'id' => $this->id,
            'filename' => $this->filename(),
            'size' => (int) $this->size,
            'model' => $this->model,
            'model_id' => $this->model_id,
            'url' => $this->showUrl(),
            'thumb_url' => $this->showUrl('default'),
            'created_at' => $this->created_at?->toJSON(),
            'website' => $website === null ? null : [
                'id' => $website->id,
                'domain' => $website->domain,
            ],
            'company' => $company === null ? null : [
                'id' => $company->id,
                'name' => $company->name,
            ],
            'customer' => $customer === null ? null : [
                'id' => $customer->id,
                'name' => $customer->name,
            ],
        ];
    }
}
