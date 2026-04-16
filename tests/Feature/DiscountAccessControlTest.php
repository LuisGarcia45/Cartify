<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DiscountAccessControlTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function cashier_cannot_manage_discounts_even_with_professional_plan(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);

        $cashier = User::factory()->professional()->create();
        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurant->id,
            'user_id'       => $cashier->id,
            'role'          => RestaurantStaffAssignment::ROLE_CASHIER,
        ]);
        $cashier->setCurrentRestaurant($restaurant);

        $component = Livewire::actingAs($cashier)->test(\App\Livewire\PaymentsPanel::class);
        $this->assertFalse($component->get('canManageDiscounts'));
    }

    /** @test */
    public function manager_can_manage_discounts_when_owner_has_professional_plan(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);

        $manager = User::factory()->basic()->create();
        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurant->id,
            'user_id'       => $manager->id,
            'role'          => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
        $manager->setCurrentRestaurant($restaurant);

        $component = Livewire::actingAs($manager)->test(\App\Livewire\PaymentsPanel::class);
        $this->assertTrue($component->get('canManageDiscounts'));
    }

    /** @test */
    public function manager_cannot_manage_discounts_when_owner_has_basic_plan(): void
    {
        $owner = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);

        $manager = User::factory()->professional()->create();
        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurant->id,
            'user_id'       => $manager->id,
            'role'          => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
        $manager->setCurrentRestaurant($restaurant);

        $component = Livewire::actingAs($manager)->test(\App\Livewire\PaymentsPanel::class);
        $this->assertFalse($component->get('canManageDiscounts'));
    }

    /** @test */
    public function owner_can_manage_discounts_with_professional_plan(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $owner->setCurrentRestaurant($restaurant);

        $component = Livewire::actingAs($owner)->test(\App\Livewire\PaymentsPanel::class);
        $this->assertTrue($component->get('canManageDiscounts'));
    }
}
