<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'restaurant_id'                        => Restaurant::factory(),
            'table_id'                             => null,
            'order_number'                         => 'ORD-'.fake()->unique()->numberBetween(1000, 999999),
            'status'                               => 'pending',
            'total'                                => 50.00,
            'subtotal_before_discounts'            => 50.00,
            'discount_total'                       => 0.00,
            'notes'                                => null,
            'confirmed_at'                         => null,
            'paid_at'                              => null,
            'payment_method'                       => null,
            'collected_by_user_id'                 => null,
            'automatic_pricing_locked_at'          => null,
            'automatic_pricing_locked_by_user_id'  => null,
            'automatic_pricing_lock_reason'        => null,
        ];
    }

    public function pending(): static   { return $this->state(['status' => 'pending']); }
    public function confirmed(): static { return $this->state(['status' => 'confirmed', 'confirmed_at' => now()]); }
    public function preparing(): static { return $this->state(['status' => 'preparing', 'confirmed_at' => now()]); }
    public function ready(): static     { return $this->state(['status' => 'ready',     'confirmed_at' => now()]); }
    public function delivered(): static { return $this->state(['status' => 'delivered', 'confirmed_at' => now()]); }
    public function cancelled(): static { return $this->state(['status' => 'cancelled']); }

    public function paid(): static
    {
        return $this->state([
            'status'         => 'paid',
            'confirmed_at'   => now(),
            'paid_at'        => now(),
            'payment_method' => 'cash',
        ]);
    }
}
