<?php

namespace Database\Seeders;

use App\Enums\Channel;
use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Models\Company;
use App\Models\Integration;
use Illuminate\Database\Seeder;

class IntegrationSeeder extends Seeder
{
    /**
     * Seed one Zernio account per messaging channel for the first company.
     */
    public function run(): void
    {
        $company = Company::query()->orderBy('id')->first();

        if ($company === null) {
            return;
        }

        $accounts = [
            ['channel' => Channel::WhatsApp, 'name' => 'Zernio WhatsApp', 'external_account_id' => 'zernio-wa-demo'],
            ['channel' => Channel::Instagram, 'name' => 'Zernio Instagram', 'external_account_id' => 'zernio-ig-demo'],
            ['channel' => Channel::Telegram, 'name' => 'Zernio Telegram', 'external_account_id' => 'zernio-tg-demo'],
        ];

        foreach ($accounts as $account) {
            Integration::query()->updateOrCreate(
                [
                    'provider' => IntegrationProvider::Zernio,
                    'external_account_id' => $account['external_account_id'],
                ],
                [
                    'company_id' => $company->id,
                    'channel' => $account['channel'],
                    'name' => $account['name'],
                    'status' => IntegrationStatus::Active,
                    'webhook_secret' => config('services.zernio.webhook_secret'),
                ],
            );
        }
    }
}
