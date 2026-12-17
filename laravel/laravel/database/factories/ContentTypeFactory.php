<?php

namespace Database\Factories;

use App\Models\ContentType;
use App\Models\WebSite;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ContentType>
 */
class ContentTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => WebSite::factory(),
            'company_id' => fn (array $attributes): int => (int) WebSite::query()->findOrFail($attributes['website_id'])->company_id,
            'title' => [
                'tr' => fake()->words(2, true),
                'en' => fake()->words(2, true),
            ],
            'fields' => [
                ['id' => (string) Str::uuid(), 'name' => 'prologue', 'type' => 'text', 'required' => true, 'sort' => 1],
                ['id' => (string) Str::uuid(), 'name' => 'alt başlık', 'type' => 'input', 'required' => false, 'sort' => 2],
            ],
            'single' => false,
            'active' => true,
            'has_keywords' => false,
            'has_images' => false,
            'has_seo' => true,
            'has_lang' => true,
            'has_view_until' => true,
            'has_link' => false,
            'has_count' => true,
            'has_priority' => false,
            'resize_array' => null,
            'show_in_menu' => false,
            'count' => null,
            'icon' => null,
            'share_sm' => false,
        ];
    }
}
