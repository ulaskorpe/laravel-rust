<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IntegrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'provider' => $this->provider->value,
            'channel' => $this->channel->value,
            'name' => $this->name,
            'external_account_id' => $this->external_account_id,
            'account_identifier' => $this->account_identifier,
            'account_name' => $this->account_name,
            'status' => $this->status->value,
            'last_event_at' => $this->last_event_at?->toJSON(),
        ];
    }
}
