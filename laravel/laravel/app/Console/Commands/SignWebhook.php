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
        {file? : Path to a JSON file containing the exact request body}
        {--body= : Inline JSON body instead of a file}
        {--header : Print only the header value}';

    /**
     * @var string
     */
    protected $description = 'Compute the X-Zernio-Signature header value for a JSON body';

    public function handle(WebhookSigner $signer): int
    {
        $inline = $this->option('body');
        $path = $this->argument('file');

        if ($inline === null && $path === null) {
            $this->error('Provide a file argument or --body=<json>.');

            return self::FAILURE;
        }

        if ($inline !== null) {
            $body = (string) $inline;
        } else {
            if (! File::exists((string) $path)) {
                $this->error("File not found: {$path}");

                return self::FAILURE;
            }

            $body = File::get((string) $path);
        }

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
