<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\WebSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebSite>
 */
class WebSiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'domain' => fake()->unique()->domainName(),
            'status' => 'online',
            'site_logo' => null,
            'social_media_links' => [],
            'contact_information' => [],
            'seo_information' => [],
            'component_list' => [],
            'languages' => ['TR', 'EN'],
            'suspended_data' => [
                'title' => ['TR' => '', 'EN' => ''],
                'text' => ['TR' => '', 'EN' => ''],
            ],
            'media_library' => [],
            'allowed_users' => [],
        ];
    }
}
