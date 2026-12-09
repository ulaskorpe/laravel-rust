<?php

namespace Tests\Feature;

use App\Enums\Channel;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Models\Integration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class SimulateWebhookTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_it_posts_a_signed_webhook_to_the_gateway(): void
    {
        $this->integration();

        Http::fake(['*' => Http::response(['status' => 'queued'], 202)]);

        $this->artisan('webhooks:simulate', [
            '--channel' => 'whatsapp',
            '--account' => 'zernio-wa-test',
            '--name' => 'Ayse Yilmaz',
            '--text' => 'Merhaba',
        ])->assertSuccessful();

        Http::assertSent(function ($request): bool {
            $signature = $request->header('X-Zernio-Signature')[0] ?? '';
            $expected = 'sha256='.hash_hmac('sha256', $request->body(), (string) config('services.zernio.webhook_secret'));

            return str_contains($request->url(), '/webhooks/zernio')
                && $signature === $expected
                && $request->data()['account_id'] === 'zernio-wa-test'
                && $request->data()['conversation']['contact']['name'] === 'Ayse Yilmaz'
                && $request->data()['message']['text'] === 'Merhaba';
        });
    }

    public function test_it_fails_when_no_integration_matches(): void
    {
        Http::fake();

        $this->artisan('webhooks:simulate', ['--channel' => 'telegram'])
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_it_reports_an_unreachable_gateway_without_a_stack_trace(): void
    {
        $this->integration();

        Http::fake(fn () => throw new ConnectionException('Could not resolve host: laravel-rust-gateway'));

        $this->artisan('webhooks:simulate', ['--channel' => 'whatsapp'])
            ->expectsOutputToContain('Gateway is not reachable')
            ->expectsOutputToContain('docker compose up -d rust-gateway')
            ->assertFailed();
    }

    public function test_it_signs_a_json_file_for_postman(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'wh').'.json';
        file_put_contents($path, '{"account":"+905551112233"}');

        $expected = 'sha256='.hash_hmac('sha256', '{"account":"+905551112233"}', (string) config('services.zernio.webhook_secret'));

        $this->artisan('webhooks:sign', ['file' => $path, '--header' => true])
            ->expectsOutput($expected)
            ->assertSuccessful();

        @unlink($path);
    }

    private function integration(): Integration
    {
        return Integration::query()->create([
            'user_id' => $this->admin->id,
            'provider' => IntegrationProvider::Zernio,
            'channel' => Channel::WhatsApp,
            'name' => 'Test',
            'external_account_id' => 'zernio-wa-test',
            'account_identifier' => '+905551112233',
            'account_name' => 'Otel On Buro WhatsApp',
            'status' => IntegrationStatus::Active,
        ]);
    }
}
