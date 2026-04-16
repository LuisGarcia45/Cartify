<?php

namespace Tests\Feature;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PaymentCollectionTest extends TestCase
{
    use RefreshDatabase;

    private function makeDeliveredOrder(): array
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $table = Table::factory()->occupied()->create(['restaurant_id' => $restaurant->id]);
        $order = Order::factory()->delivered()->create([
            'restaurant_id' => $restaurant->id,
            'table_id'      => $table->id,
            'total'         => 50.00,
        ]);

        $cashier = User::factory()->basic()->create();
        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurant->id,
            'user_id'       => $cashier->id,
            'role'          => RestaurantStaffAssignment::ROLE_CASHIER,
        ]);
        $cashier->setCurrentRestaurant($restaurant);

        return compact('owner', 'restaurant', 'table', 'order', 'cashier');
    }

    /** @test */
    public function cashier_can_collect_payment(): void
    {
        Event::fake();
        ['cashier' => $cashier, 'order' => $order] = $this->makeDeliveredOrder();

        $this->actingAs($cashier)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertRedirect(route('payments.index'));

        $this->assertEquals('paid', $order->fresh()->status);
        $this->assertEquals('cash', $order->fresh()->payment_method);
    }

    /** @test */
    public function double_payment_does_not_duplicate_action_log(): void
    {
        Event::fake();
        ['cashier' => $cashier, 'order' => $order] = $this->makeDeliveredOrder();

        $this->actingAs($cashier)->patch(route('payments.collect', $order), ['payment_method' => 'cash']);
        $countAfterFirst = $order->actionLogs()->where('action', 'payment_collected')->count();

        $this->actingAs($cashier)->patch(route('payments.collect', $order), ['payment_method' => 'card']);
        $countAfterSecond = $order->actionLogs()->where('action', 'payment_collected')->count();

        $this->assertEquals(1, $countAfterFirst);
        $this->assertEquals(1, $countAfterSecond);
        $this->assertEquals('cash', $order->fresh()->payment_method);
    }

    /** @test */
    public function cannot_collect_on_non_delivered_order(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $order = Order::factory()->confirmed()->create(['restaurant_id' => $restaurant->id]);
        $owner->setCurrentRestaurant($restaurant);

        $this->actingAs($owner)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertEquals('confirmed', $order->fresh()->status);
    }

    /** @test */
    public function cannot_collect_from_another_restaurant(): void
    {
        $owner1 = User::factory()->professional()->create();
        $r1 = Restaurant::factory()->create(['user_id' => $owner1->id]);
        $order = Order::factory()->delivered()->create(['restaurant_id' => $r1->id]);

        $owner2 = User::factory()->professional()->create();
        $r2 = Restaurant::factory()->create(['user_id' => $owner2->id]);
        $owner2->setCurrentRestaurant($r2);

        $this->actingAs($owner2)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertForbidden();
    }

    /** @test */
    public function update_status_rejects_paid(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $order = Order::factory()->delivered()->create(['restaurant_id' => $restaurant->id]);
        $owner->setCurrentRestaurant($restaurant);

        $this->actingAs($owner)
            ->patch(route('orders.update-status', $order), ['status' => 'paid'])
            ->assertSessionHasErrors();

        $this->assertEquals('delivered', $order->fresh()->status);
    }

    /** @test */
    public function update_status_accepts_valid_transition(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $order = Order::factory()->pending()->create(['restaurant_id' => $restaurant->id]);
        $owner->setCurrentRestaurant($restaurant);

        $this->actingAs($owner)
            ->patch(route('orders.update-status', $order), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->assertEquals('confirmed', $order->fresh()->status);
    }
}
