<?php

namespace App\Console\Commands;

use App\Enums\Channel;
use App\Enums\IntegrationStatus;
use App\Models\Integration;
use App\Services\WebhookPayloadFactory;
use App\Services\WebhookSigner;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class SimulateWebhook extends Command
{
    /**
     * @var string
     */
    protected $signature = 'webhooks:simulate
        {--channel=whatsapp : whatsapp, instagram, telegram, facebook or web}
        {--account= : external_account_id of the integration (defaults to the first active one)}
        {--name= : Contact display name}
        {--text= : Message body}
        {--consume : Drain the queue once after posting}';

    /**
     * @var string
     */
    protected $description = 'Send a fake Zernio webhook over HTTP so a new conversation is created';

    public function handle(WebhookPayloadFactory $factory, WebhookSigner $signer): int
    {
        $channel = Channel::tryFrom((string) $this->option('channel'));

        if ($channel === null) {
            $this->error('Unsupported channel. Use whatsapp, instagram, telegram, facebook or web.');

            return self::FAILURE;
        }

        $integration = $this->resolveIntegration($channel);

        if (! $integration instanceof Integration) {
            $this->error("No active integration found for channel [{$channel->value}]. Run: php artisan db:seed --class=IntegrationSeeder");

            return self::FAILURE;
        }

        $payload = $factory->make(
            $integration,
            $channel,
            $this->option('name'),
            $this->option('text'),
        );
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $url = rtrim((string) config('services.zernio.gateway_url'), '/').'/webhooks/zernio';

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'X-Zernio-Signature' => $signer->sign($body),
            ])->withBody($body, 'application/json')->post($url);
        } catch (ConnectionException $exception) {
            $this->error("Gateway is not reachable at {$url}.");
            $this->line('  '.$exception->getMessage());
            $this->line('  Start it with: docker compose up -d rust-gateway');

            return self::FAILURE;
        }

        if ($response->failed()) {
            $this->error("Gateway rejected the webhook ({$response->status()}): {$response->body()}");

            return self::FAILURE;
        }

        $this->info("Posted {$channel->value} webhook to {$url} ({$response->status()}).");
        $this->line("  integration: #{$integration->id} {$integration->name} ({$integration->account_identifier})");
        $this->line("  contact:     {$payload['conversation']['contact']['name']} ({$payload['conversation']['contact']['id']})");
        $this->line("  message:     {$payload['message']['text']}");

        if ($this->option('consume')) {
            $this->call('webhooks:consume', ['--once' => true]);
        }

        return self::SUCCESS;
    }

    private function resolveIntegration(Channel $channel): ?Integration
    {
        $account = $this->option('account');

        return Integration::query()
            ->where('channel', $channel)
            ->where('status', IntegrationStatus::Active)
            ->when($account !== null, fn ($query) => $query->where('external_account_id', (string) $account))
            ->orderBy('id')
            ->first();
    }
}
