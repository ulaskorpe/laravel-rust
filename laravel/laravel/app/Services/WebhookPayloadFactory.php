<?php

namespace App\Services;

use App\Enums\Channel;
use App\Models\Integration;
use Illuminate\Support\Str;

class WebhookPayloadFactory
{
    /**
     * Build a Zernio-shaped payload for a fake inbound message.
     *
     * @return array<string, mixed>
     */
    public function make(
        Integration $integration,
        Channel $channel,
        ?string $contactName = null,
        ?string $text = null,
        ?string $suffix = null,
    ): array {
        $suffix ??= Str::lower(Str::random(6));
        $isWhatsApp = $channel === Channel::WhatsApp;

        return [
            'event' => 'message.received',
            'account_id' => $integration->external_account_id,
            'channel' => $channel->value,
            'conversation' => [
                'id' => $channel->value.'-'.$suffix,
                'contact' => [
                    'id' => 'contact-'.$suffix,
                    'name' => $contactName ?: 'Test Contact '.$suffix,
                    'phone' => $isWhatsApp ? '+90555'.random_int(1000000, 9999999) : null,
                    'username' => $isWhatsApp ? null : 'test_'.$suffix,
                ],
            ],
            'message' => [
                'id' => 'msg-'.$suffix,
                'type' => 'text',
                'text' => $text ?: 'Merhaba, rezervasyon hakkinda bilgi alabilir miyim?',
                'timestamp' => now()->toIso8601String(),
            ],
        ];
    }
}
