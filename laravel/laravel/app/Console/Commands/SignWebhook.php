<?php

namespace App\Console\Commands;

use App\Services\WebhookSigner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class SignWebhook extends Command
{
    /**
     * @var string
     */
    protected $signature = 'webhooks:sign
        {file : Path to a JSON file containing the exact request body}
        {--header : Print only the header value}';

    /**
     * @var string
     */
    protected $description = 'Compute the X-Zernio-Signature header value for a JSON body';

    public function handle(WebhookSigner $signer): int
    {
        $path = (string) $this->argument('file');

        if (! File::exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $body = File::get($path);
        $signature = $signer->sign($body);

        if ($this->option('header')) {
            $this->line($signature);

            return self::SUCCESS;
        }

        $this->line('X-Zernio-Signature: '.$signature);
        $this->line('secret: '.$signer->secret());
        $this->line('bytes: '.strlen($body));

        return self::SUCCESS;
    }
}
