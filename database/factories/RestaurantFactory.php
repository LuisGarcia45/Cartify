<?php

namespace Database\Factories;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    protected $model = Restaurant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'slug' => fn () => 'r-'.fake()->unique()->numberBetween(100000, 999999999),
            'whatsapp_number' => null,
            'logo' => null,
            'public_menu_header_background' => Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND,
            'public_menu_main_background' => Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND,
            'public_menu_hero_kicker' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER,
            'public_menu_hero_title' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE,
            'public_menu_hero_body' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY,
            'public_menu_hero_gradient_from' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM,
            'public_menu_hero_gradient_via' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA,
            'public_menu_hero_gradient_to' => Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO,
        ];
    }
}
