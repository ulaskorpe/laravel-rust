<?php

namespace Database\Factories;

use App\Models\Content;
use App\Models\ContentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Content>
 */
class ContentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'content_type_id' => ContentType::factory(),
            'website_id' => fn (array $attributes): int => (int) ContentType::query()->findOrFail($attributes['content_type_id'])->website_id,
            'keywords' => null,
            'description' => null,
            'link' => null,
            'count' => 1,
            'view_count' => 0,
            'lang' => 'tr',
            'show_post' => true,
            'copied' => false,
            'view_until' => null,
        ];
    }
}
