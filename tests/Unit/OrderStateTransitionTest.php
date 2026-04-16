<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStateTransitionTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(string $status, ?Table $table = null): Order
    {
        $restaurant = Restaurant::factory()->create();
        return Order::factory()->create([
            'restaurant_id' => $restaurant->id,
            'table_id'      => $table?->id,
            'status'        => $status,
            'confirmed_at'  => in_array($status, ['confirmed','preparing','ready','delivered']) ? now() : null,
        ]);
    }

    /** @test */
    public function delivered_order_can_be_cancelled(): void
    {
        $order = $this->makeOrder('delivered');
        $order->safeTransitionTo('cancelled');
        $this->assertEquals('cancelled', $order->fresh()->status);
    }

    /** @test */
    public function table_is_released_when_delivered_order_is_cancelled(): void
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

    /** @test */
    public function safe_transition_throws_on_invalid_transition(): void
    {
        $order = $this->makeOrder('pending');
        $this->expectException(\DomainException::class);
        $order->safeTransitionTo('ready');
    }

    /** @test */
    public function safe_transition_throws_on_paid(): void
    {
        $order = $this->makeOrder('delivered');
        $this->expectException(\InvalidArgumentException::class);
        $order->safeTransitionTo('paid');
    }

    /** @test */
    public function safe_transition_detects_already_advanced_state(): void
    {
        $order = $this->makeOrder('pending');
        // Simula que otro proceso ya avanzó el estado
        $order->update(['status' => 'confirmed', 'confirmed_at' => now()]);

        $this->expectException(\DomainException::class);
        $order->safeTransitionTo('confirmed');
    }

    /** @test */
    public function mark_as_paid_throws_if_already_paid(): void
    {
        $order = $this->makeOrder('paid');
        $this->expectException(\DomainException::class);
        $order->markAsPaid(1, 'cash');
    }

    /** @test */
    public function mark_as_paid_throws_without_payment_method(): void
    {
        $order = $this->makeOrder('delivered');
        $this->expectException(\InvalidArgumentException::class);
        $order->markAsPaid(1, null);
    }

    /** @test */
    public function mark_as_paid_throws_if_not_delivered(): void
    {
        $order = $this->makeOrder('confirmed');
        $this->expectException(\DomainException::class);
        $order->markAsPaid(1, 'cash');
    }

    /** @test */
    public function mark_as_paid_releases_table(): void
    {
        $restaurant = Restaurant::factory()->create();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $restaurant->id]);
        $order = Order::factory()->delivered()->create([
            'restaurant_id' => $restaurant->id,
            'table_id'      => $table->id,
        ]);

        $order->markAsPaid(1, 'cash');

        $this->assertEquals('paid', $order->fresh()->status);
        $this->assertEquals(Table::STATUS_AVAILABLE, $table->fresh()->status);
    }

    /** @test */
    public function mark_as_paid_records_action_log(): void
    {
        $order = $this->makeOrder('delivered');
        $order->markAsPaid(1, 'card');

        $log = $order->actionLogs()->where('action', 'payment_collected')->first();
        $this->assertNotNull($log);
        $this->assertEquals('card', data_get($log->meta, 'payment_method'));
    }
}
