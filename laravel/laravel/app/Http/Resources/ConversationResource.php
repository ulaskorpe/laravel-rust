<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'channel' => $this->channel->value,
            'status' => $this->status->value,
            'external_id' => $this->external_id,
            'last_message_at' => $this->last_message_at?->toJSON(),
            'contact' => $this->whenLoaded('contact', fn (): array => [
                'id' => $this->contact->id,
                'full_name' => $this->contact->full_name,
                'phone' => $this->contact->phone,
                'external_id' => $this->contact->external_id,
                'status' => $this->contact->status->value,
            ]),
            'integration' => $this->whenLoaded('integration', fn (): array => [
                'id' => $this->integration->id,
                'provider' => $this->integration->provider->value,
                'name' => $this->integration->name,
                'account_identifier' => $this->integration->account_identifier,
                'account_name' => $this->integration->account_name,
            ]),
            'owner' => $this->whenLoaded('user', fn (): array => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'latest_message' => $this->whenLoaded('latestMessage', fn () => $this->latestMessage === null ? null : [
                'id' => $this->latestMessage->id,
                'direction' => $this->latestMessage->direction->value,
                'content_type' => $this->latestMessage->content_type->value,
                'body' => $this->latestMessage->body,
                'sent_at' => $this->latestMessage->sent_at?->toJSON(),
            ]),
        ];
    }
}
