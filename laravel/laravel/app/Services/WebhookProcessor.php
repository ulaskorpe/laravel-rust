<?php

namespace App\Services;

use App\Enums\Channel;
use App\Enums\ContactStatus;
use App\Enums\ConversationStatus;
use App\Enums\IntegrationStatus;
use App\Enums\MessageContentType;
use App\Enums\MessageDirection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Integration;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebhookProcessor
{
    /**
     * Store one normalized inbound webhook as a contact, conversation and message.
     *
     * @param  array<string, mixed>  $payload
     */
    public function process(array $payload): ?Conversation
    {
        if (! $this->isValid($payload)) {
            Log::warning('webhook: invalid payload', ['payload' => $payload]);

            return null;
        }

        $integration = $this->resolveIntegration($payload);

        if ($integration === null) {
            Log::warning('webhook: integration not found', [
                'provider' => $payload['provider'],
                'account_id' => $payload['account_id'],
            ]);

            return null;
        }

        return DB::transaction(function () use ($integration, $payload): Conversation {
            $channel = Channel::from($payload['channel']);
            $contactData = $payload['contact'];
            $messageData = $payload['message'];
            $sentAt = $this->parseTimestamp($messageData['sent_at'] ?? null);

            $contact = Contact::query()->firstOrCreate(
                [
                    'user_id' => $integration->user_id,
                    'channel' => $channel,
                    'external_id' => $contactData['external_id'],
                ],
                [
                    'full_name' => $contactData['name'] ?? null,
                    'phone' => $contactData['phone'] ?? null,
                    'source' => $channel,
                    'status' => ContactStatus::Lead,
                    'last_seen_at' => $sentAt,
                ],
            );

            $contact->forceFill([
                'full_name' => $contactData['name'] ?? $contact->full_name,
                'phone' => $contactData['phone'] ?? $contact->phone,
                'last_seen_at' => $sentAt,
            ])->save();

            $conversation = Conversation::query()->firstOrCreate(
                [
                    'integration_id' => $integration->id,
                    'external_id' => $payload['conversation_id'],
                ],
                [
                    'user_id' => $integration->user_id,
                    'contact_id' => $contact->id,
                    'channel' => $channel,
                    'status' => ConversationStatus::Open,
                    'last_message_at' => $sentAt,
                ],
            );

            $conversation->forceFill([
                'contact_id' => $contact->id,
                'last_message_at' => $sentAt,
            ])->save();

            Message::query()->firstOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'external_id' => $messageData['external_id'],
                ],
                [
                    'direction' => MessageDirection::Inbound,
                    'content_type' => MessageContentType::tryFrom($messageData['content_type'] ?? 'text') ?? MessageContentType::Text,
                    'body' => $messageData['body'] ?? null,
                    'media_url' => $messageData['media_url'] ?? null,
                    'sent_at' => $sentAt,
                ],
            );

            $integration->forceFill(['last_event_at' => now()])->save();

            return $conversation;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function isValid(array $payload): bool
    {
        foreach (['channel', 'conversation_id', 'contact', 'message'] as $key) {
            if (! isset($payload[$key])) {
                return false;
            }
        }

        $hasIntegration = isset($payload['integration_id']) && $payload['integration_id'] !== '';
        $hasAccount = isset($payload['account_id']) || isset($payload['account']);

        if (! $hasIntegration && ! $hasAccount) {
            return false;
        }

        return isset($payload['contact']['external_id'], $payload['message']['external_id'])
            && Channel::tryFrom((string) $payload['channel']) !== null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function resolveIntegration(array $payload): ?Integration
    {
        $integrationId = $payload['integration_id'] ?? null;

        if ($integrationId !== null && $integrationId !== '') {
            return Integration::query()
                ->whereKey((int) $integrationId)
                ->where('status', IntegrationStatus::Active)
                ->first();
        }

        $account = (string) ($payload['account_id'] ?? $payload['account'] ?? '');

        return Integration::query()
            ->where('provider', (string) $payload['provider'])
            ->where('status', IntegrationStatus::Active)
            ->where(function (Builder $query) use ($account): void {
                $query->where('external_account_id', $account)
                    ->orWhere('account_identifier', $account);
            })
            ->first();
    }

    private function parseTimestamp(?string $value): CarbonImmutable
    {
        if ($value === null || $value === '') {
            return CarbonImmutable::now();
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return CarbonImmutable::now();
        }
    }
}
