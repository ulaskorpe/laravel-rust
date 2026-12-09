<?php

namespace App\Services;

class WebhookSigner
{
    public function __construct(private readonly ?string $secret = null) {}

    /**
     * Sign a raw request body the way the Rust gateway expects it.
     */
    public function sign(string $body): string
    {
        return 'sha256='.hash_hmac('sha256', $body, $this->secret());
    }

    /**
     * Sign an array payload after encoding it exactly as it will be sent.
     *
     * @param  array<string, mixed>  $payload
     */
    public function signPayload(array $payload): string
    {
        return $this->sign(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function secret(): string
    {
        return (string) ($this->secret ?? config('services.zernio.webhook_secret'));
    }
}
