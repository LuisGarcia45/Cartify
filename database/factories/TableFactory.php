<?php

namespace Database\Factories;

use App\Models\Restaurant;
use App\Models\Table;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TableFactory extends Factory
{
    protected $model = Table::class;

    public function definition(): array
    {
        return [
            'restaurant_id' => Restaurant::factory(),
            'number'        => fake()->unique()->numberBetween(1, 9999),
            'qr_code'       => (string) Str::uuid(),
            'status'        => Table::STATUS_AVAILABLE,
            'capacity'      => 4,
        ];
    }

    public function available(): static { return $this->state(['status' => Table::STATUS_AVAILABLE]); }
    public function occupied(): static  { return $this->state(['status' => Table::STATUS_OCCUPIED]); }
}
