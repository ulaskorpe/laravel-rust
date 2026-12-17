<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Counter;
use App\Models\WebSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Counter>
 */
class CounterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'website_id' => WebSite::factory(),
            'ip_address' => fake()->ipv4(),
            'country' => fake()->country(),
            'city' => fake()->city(),
            'count' => fake()->numberBetween(1, 5),
            'date' => now()->toDateString(),
        ];
    }
}
