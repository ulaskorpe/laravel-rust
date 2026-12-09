<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\ConversationStatus;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Integration;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_admin_only_sees_their_company_conversations(): void
    {
        $this->seedConversation($this->company, 'wa-1', 'Ayse');
        $this->seedConversation($this->otherCompany, 'wa-2', 'Cora');

        $this->actingAs($this->admin)
            ->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.contact.full_name', 'Ayse')
            ->assertJsonPath('data.0.channel', 'whatsapp')
            ->assertJsonPath('data.0.latest_message.body', 'Merhaba');
    }

    public function test_super_admin_sees_all_and_can_filter_by_channel(): void
    {
        $this->seedConversation($this->company, 'wa-1', 'Ayse', Channel::WhatsApp);
        $this->seedConversation($this->otherCompany, 'tg-1', 'Cora', Channel::Telegram);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/conversations?channel=telegram')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.channel', 'telegram');
    }

    public function test_messages_endpoint_is_scoped_to_company(): void
    {
        $own = $this->seedConversation($this->company, 'wa-1', 'Ayse');
        $foreign = $this->seedConversation($this->otherCompany, 'wa-2', 'Cora');

        $this->actingAs($this->admin)
            ->getJson("/api/conversations/{$own->id}/messages")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Merhaba');

        $this->actingAs($this->admin)
            ->getJson("/api/conversations/{$foreign->id}/messages")
            ->assertNotFound();
    }

    private function seedConversation(Company $company, string $externalId, string $name, Channel $channel = Channel::WhatsApp): Conversation
    {
        $integration = Integration::query()->create([
            'company_id' => $company->id,
            'provider' => 'zernio',
            'channel' => $channel,
            'name' => 'Test',
            'external_account_id' => 'acc-'.$externalId,
            'status' => 'active',
        ]);

        $contact = Contact::query()->create([
            'company_id' => $company->id,
            'channel' => $channel,
            'external_id' => 'contact-'.$externalId,
            'full_name' => $name,
            'source' => $channel,
            'status' => 'lead',
        ]);

        $conversation = Conversation::query()->create([
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'integration_id' => $integration->id,
            'channel' => $channel,
            'external_id' => $externalId,
            'status' => ConversationStatus::Open,
            'last_message_at' => now(),
        ]);

        Message::query()->create([
            'conversation_id' => $conversation->id,
            'direction' => 'inbound',
            'content_type' => 'text',
            'body' => 'Merhaba',
            'external_id' => 'msg-'.$externalId,
            'sent_at' => now(),
        ]);

        return $conversation;
    }
}
