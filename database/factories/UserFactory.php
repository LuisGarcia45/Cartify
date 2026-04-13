<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'access_level' => User::ACCESS_LEVEL_RESTAURANT_OWNER,
            'is_admin' => false,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_level' => User::ACCESS_LEVEL_SYSTEM_ADMIN,
            'is_admin' => true,
        ]);
    }

    public function core(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_level' => User::ACCESS_LEVEL_CORE,
            'is_admin' => false,
        ]);
    }

    public function basic(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_level' => User::ACCESS_LEVEL_BASIC,
            'is_admin' => false,
        ]);
    }

    public function professional(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_level' => User::ACCESS_LEVEL_PROFESSIONAL,
            'is_admin' => false,
        ]);
    }

    public function complete(): static
    {
        return $this->state(fn (array $attributes) => [
            'access_level' => User::ACCESS_LEVEL_COMPLETE,
            'is_admin' => false,
        ]);
    }

    public function multiRestaurantOwner(): static
    {
        return $this->complete();
    }
}
