<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\CategoryType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_type_id' => CategoryType::factory(),
            'name' => [
                'tr' => fake()->words(2, true),
                'en' => fake()->words(2, true),
            ],
            'icon' => null,
            'active' => true,
            'description' => null,
            'count' => 1,
            'parent_id' => 0,
            'product_count' => 0,
        ];
    }
}
