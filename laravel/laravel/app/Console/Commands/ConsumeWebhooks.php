<?php

namespace App\Console\Commands;

use App\Services\WebhookProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use JsonException;
use Throwable;

class ConsumeWebhooks extends Command
{
    /**
     * @var string
     */
    protected $signature = 'webhooks:consume {--once : Process a single webhook and exit} {--queue=webhook:inbound}';

    /**
     * @var string
     */
    protected $description = 'Consume inbound webhooks from the Redis queue and store them as conversations';

    public function handle(WebhookProcessor $processor): int
    {
        $queue = (string) $this->option('queue');
        $once = (bool) $this->option('once');
        $connection = Redis::connection('webhooks');

        $this->info("Listening on Redis queue [{$queue}]...");

        while (true) {
            $item = $connection->brpop([$queue], 5);

            if (! is_array($item) || count($item) < 2) {
                if ($once) {
                    $this->line('Queue is empty.');

                    break;
                }

                continue;
            }

            [, $payload] = $item;

            try {
                $data = json_decode((string) $payload, true, 512, JSON_THROW_ON_ERROR);
                $conversation = $processor->process($data);

                if ($conversation !== null) {
                    $this->info("Stored message for conversation #{$conversation->id} ({$conversation->channel->value}).");
                } else {
                    $this->warn('Webhook skipped: integration not found or payload invalid.');
                }
            } catch (JsonException $exception) {
                $this->error("Invalid JSON payload: {$exception->getMessage()}");
            } catch (Throwable $exception) {
                $this->error("Failed to process webhook: {$exception->getMessage()}");
            }

            if ($once) {
                break;
            }
        }

        return self::SUCCESS;
    }
}
