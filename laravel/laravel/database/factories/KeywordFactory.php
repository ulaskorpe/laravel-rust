<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Keyword;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Keyword>
 */
class KeywordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'customer_id' => Customer::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'approved' => true,
        ];
    }
}
