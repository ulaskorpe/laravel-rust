<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'direction' => $this->direction->value,
            'content_type' => $this->content_type->value,
            'body' => $this->body,
            'media_url' => $this->media_url,
            'external_id' => $this->external_id,
            'sent_at' => $this->sent_at?->toJSON(),
            'delivered_at' => $this->delivered_at?->toJSON(),
            'read_at' => $this->read_at?->toJSON(),
        ];
    }
}
