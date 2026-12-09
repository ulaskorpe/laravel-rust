<?php

namespace Database\Seeders;

use App\Enums\Channel;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Models\Integration;
use App\Models\User;
use Illuminate\Database\Seeder;

class IntegrationSeeder extends Seeder
{
    /**
     * Seed one Zernio account per messaging channel for the first inbox owner.
     */
    public function run(): void
    {
        $user = User::query()->whereNotNull('company_id')->orderBy('id')->first();

        if ($user === null) {
            return;
        }

        $accounts = [
            [
                'channel' => Channel::WhatsApp,
                'name' => 'Zernio WhatsApp',
                'external_account_id' => 'zernio-wa-demo',
                'account_identifier' => '+905551112233',
                'account_name' => 'Otel On Buro WhatsApp',
            ],
            [
                'channel' => Channel::Instagram,
                'name' => 'Zernio Instagram',
                'external_account_id' => 'zernio-ig-demo',
                'account_identifier' => '@otelistanbul',
                'account_name' => 'Otel Istanbul Instagram',
            ],
            [
                'channel' => Channel::Telegram,
                'name' => 'Zernio Telegram',
                'external_account_id' => 'zernio-tg-demo',
                'account_identifier' => '@otelfrontdesk',
                'account_name' => 'Otel Front Desk Telegram',
            ],
        ];

        foreach ($accounts as $account) {
            Integration::query()->updateOrCreate(
                [
                    'provider' => IntegrationProvider::Zernio,
                    'external_account_id' => $account['external_account_id'],
                ],
                [
                    'user_id' => $user->id,
                    'channel' => $account['channel'],
                    'name' => $account['name'],
                    'account_identifier' => $account['account_identifier'],
                    'account_name' => $account['account_name'],
                    'status' => IntegrationStatus::Active,
                    'webhook_secret' => config('services.zernio.webhook_secret'),
                ],
            );
        }
    }
}
