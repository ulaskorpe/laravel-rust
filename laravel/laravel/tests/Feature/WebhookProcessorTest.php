<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Integration;
use App\Models\Message;
use App\Services\WebhookProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class WebhookProcessorTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_it_stores_contact_conversation_and_message(): void
    {
        $this->integration(Channel::WhatsApp, 'zernio-wa-test');

        $conversation = app(WebhookProcessor::class)->process($this->payload('zernio-wa-test', 'whatsapp'));

        $this->assertNotNull($conversation);
        $this->assertSame(Channel::WhatsApp, $conversation->channel);
        $this->assertSame($this->admin->id, $conversation->user_id);
        $this->assertDatabaseHas('contacts', [
            'user_id' => $this->admin->id,
            'channel' => 'whatsapp',
            'external_id' => '905551112233',
            'full_name' => 'Ayse Yilmaz',
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'external_id' => 'wamid.test-1',
            'body' => 'Merhaba',
        ]);
        $this->assertSame(1, Contact::count());
        $this->assertSame(1, Message::count());
    }

    public function test_it_is_idempotent_for_the_same_message(): void
    {
        $this->integration(Channel::WhatsApp, 'zernio-wa-test');
        $processor = app(WebhookProcessor::class);

        $processor->process($this->payload('zernio-wa-test', 'whatsapp'));
        $processor->process($this->payload('zernio-wa-test', 'whatsapp'));

        $this->assertSame(1, Contact::count());
        $this->assertSame(1, Conversation::count());
        $this->assertSame(1, Message::count());
    }

    public function test_it_resolves_the_integration_by_account_identifier(): void
    {
        $integration = $this->integration(Channel::WhatsApp, 'zernio-wa-test');
        $integration->forceFill(['account_identifier' => '+905551112233'])->save();

        $payload = $this->payload('ignored', 'whatsapp');
        unset($payload['account_id']);
        $payload['account'] = '+905551112233';

        $conversation = app(WebhookProcessor::class)->process($payload);

        $this->assertNotNull($conversation);
        $this->assertSame($integration->id, $conversation->integration_id);
        $this->assertSame($this->admin->id, $conversation->user_id);
    }

    public function test_it_resolves_the_integration_by_integration_id(): void
    {
        $integration = $this->integration(Channel::WhatsApp, 'zernio-wa-test');

        $payload = $this->payload('ignored', 'whatsapp');
        unset($payload['account_id']);
        $payload['integration_id'] = $integration->id;

        $conversation = app(WebhookProcessor::class)->process($payload);

        $this->assertNotNull($conversation);
        $this->assertSame($integration->id, $conversation->integration_id);
        $this->assertSame($this->admin->id, $conversation->user_id);
    }

    public function test_it_skips_unknown_integrations(): void
    {
        $this->assertNull(app(WebhookProcessor::class)->process($this->payload('missing', 'whatsapp')));
        $this->assertSame(0, Conversation::count());
    }

    private function integration(Channel $channel, string $accountId): Integration
    {
        return Integration::query()->create([
            'user_id' => $this->admin->id,
            'provider' => IntegrationProvider::Zernio,
            'channel' => $channel,
            'name' => 'Test',
            'external_account_id' => $accountId,
            'status' => IntegrationStatus::Active,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $accountId, string $channel): array
    {
        return [
            'provider' => 'zernio',
            'event' => 'message.received',
            'received_at' => '2026-12-09T10:00:00Z',
            'channel' => $channel,
            'account_id' => $accountId,
            'conversation_id' => 'conv-test-1',
            'contact' => [
                'external_id' => '905551112233',
                'name' => 'Ayse Yilmaz',
                'phone' => '+905551112233',
                'username' => null,
            ],
            'message' => [
                'external_id' => 'wamid.test-1',
                'content_type' => 'text',
                'body' => 'Merhaba',
                'media_url' => null,
                'sent_at' => '2026-12-09T10:00:00Z',
            ],
        ];
    }
}
