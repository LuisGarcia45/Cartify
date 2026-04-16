<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableStatusTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function can_create_order_returns_false_when_active_order_exists(): void
    {
        $restaurant = Restaurant::factory()->create();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $restaurant->id]);
        Order::factory()->confirmed()->create([
            'restaurant_id' => $restaurant->id,
            'table_id'      => $table->id,
        ]);

        $this->assertFalse(Table::find($table->id)->canCreateOrder());
    }

    /** @test */
    public function can_create_order_returns_true_when_no_active_orders(): void
    {
        $restaurant = Restaurant::factory()->create();
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        $this->assertTrue($table->canCreateOrder());
    }

    /** @test */
    public function table_cannot_be_set_available_while_delivered_order_active(): void
    {
        $restaurant = Restaurant::factory()->create();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $restaurant->id]);
        Order::factory()->delivered()->create([
            'restaurant_id' => $restaurant->id,
            'table_id'      => $table->id,
        ]);

        $this->expectException(\DomainException::class);
        $table->ensureStatusCanBeSet(Table::STATUS_AVAILABLE);
    }

    /** @test */
    public function table_freed_after_cancelling_delivered_order(): void
    {
        $restaurant = Restaurant::factory()->create();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $restaurant->id]);
        $order = Order::factory()->delivered()->create([
            'restaurant_id' => $restaurant->id,
            'table_id'      => $table->id,
        ]);

        $order->safeTransitionTo('cancelled');

        $this->assertEquals(Table::STATUS_AVAILABLE, $table->fresh()->status);
    }
}
