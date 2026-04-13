<?php

namespace Database\Factories;

use App\Models\PublicMenuPromotion;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicMenuPromotion>
 */
class PublicMenuPromotionFactory extends Factory
{
    protected $model = PublicMenuPromotion::class;

    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'category_id' => null,
            'badge' => 'Promo especial',
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(10),
            'starts_at' => null,
            'ends_at' => null,
            'theme' => fake()->randomElement(PublicMenuPromotion::THEMES),
            'layout_variant' => fake()->randomElement(PublicMenuPromotion::VARIANTS),
            'display_mode' => 'inline',
            'image_path' => null,
            'image_as_background' => false,
            'image_frame' => 'landscape',
            'image_only' => false,
            'cta_label' => null,
            'cta_url' => null,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}