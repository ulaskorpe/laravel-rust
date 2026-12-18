<?php

namespace Database\Factories;

use App\Models\CategoryType;
use App\Models\Company;
use App\Models\WebSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CategoryType>
 */
class CategoryTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => WebSite::factory(),
            'company_id' => fn (array $attributes): int => (int) WebSite::query()->findOrFail($attributes['website_id'])->company_id,
            'customer_id' => fn (array $attributes): int => (int) Company::query()->findOrFail($attributes['company_id'])->customer_id,
            'name' => fake()->words(2, true),
            'active' => true,
        ];
    }
}
