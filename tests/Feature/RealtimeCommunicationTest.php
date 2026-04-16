<?php

namespace Tests\Feature;

use App\Events\RestaurantOrdersUpdated;
use App\Events\RestaurantTablesUpdated;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Pruebas de comunicación en tiempo real (Reverb / WebSocket).
 *
 * Verifica que los eventos correctos se disparan en cada mutación
 * relevante del sistema (creación de pedido, cambio de estado,
 * cobro, cancelación, cambio de estado de mesa).
 *
 * Se usa Event::fake() para interceptar los eventos sin necesidad
 * de un servidor WebSocket real.
 */
class RealtimeCommunicationTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeRestaurantContext(): array
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'rt-test-' . uniqid(),
        ]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Categoría',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Producto RT',
            'price' => 20.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        return compact('owner', 'restaurant', 'category', 'product', 'table');
    }

    private function makeDeliveredOrder(array $ctx): Order
    {
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'delivered',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
            'confirmed_at' => now(),
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        return $order;
    }

    // -----------------------------------------------------------------------
    // Creación de pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function order_creation_dispatches_restaurant_orders_updated_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        )->assertStatus(200);

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) use ($ctx) {
            return $event->restaurantId === $ctx['restaurant']->id;
        });
    }

    /** @test */
    public function order_creation_event_carries_created_action(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) {
            return $event->action === 'created';
        });
    }

    /** @test */
    public function failed_order_creation_does_not_dispatch_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();

        // Mesa con pedido activo → creación fallará
        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        )->assertStatus(422);

        Event::assertNotDispatched(RestaurantOrdersUpdated::class);
    }

    // -----------------------------------------------------------------------
    // Cambio de estado del pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function order_status_change_dispatches_realtime_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'pending',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
        ]);

        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'confirmed'])
            ->assertRedirect();

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) use ($ctx, $order) {
            return $event->restaurantId === $ctx['restaurant']->id
                && $event->orderId === $order->id
                && $event->action === 'confirmed';
        });
    }

    /** @test */
    public function invalid_status_transition_does_not_dispatch_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'pending',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
        ]);

        // Saltar estados no es válido: pending → delivered
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'delivered']);

        Event::assertNotDispatched(RestaurantOrdersUpdated::class);
    }

    // -----------------------------------------------------------------------
    // Cobro de pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function payment_collection_dispatches_realtime_event_with_paid_action(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $order = $this->makeDeliveredOrder($ctx);

        $this->actingAs($ctx['owner'])
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash']);

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) use ($ctx, $order) {
            return $event->restaurantId === $ctx['restaurant']->id
                && $event->orderId === $order->id
                && $event->action === 'paid';
        });
    }

    /** @test */
    public function failed_payment_does_not_dispatch_realtime_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();

        $pendingOrder = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'pending',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
        ]);

        $this->actingAs($ctx['owner'])
            ->patch(route('payments.collect', $pendingOrder), ['payment_method' => 'cash']);

        Event::assertNotDispatched(RestaurantOrdersUpdated::class);
    }

    // -----------------------------------------------------------------------
    // Cancelación de pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function order_cancellation_dispatches_realtime_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'pending',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
        ]);

        $this->actingAs($ctx['owner'])
            ->patch(route('orders.cancel', $order))
            ->assertRedirect();

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) use ($ctx, $order) {
            return $event->restaurantId === $ctx['restaurant']->id
                && $event->orderId === $order->id
                && $event->action === 'cancelled';
        });
    }

    // -----------------------------------------------------------------------
    // Cambio de estado de mesa
    // -----------------------------------------------------------------------

    /** @test */
    public function table_status_change_dispatches_tables_updated_event(): void
    {
        Event::fake([RestaurantTablesUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $table = $ctx['table'];

        $table->update(['status' => Table::STATUS_OCCUPIED]);

        Event::assertDispatched(RestaurantTablesUpdated::class, function ($event) use ($ctx, $table) {
            return $event->restaurantId === $ctx['restaurant']->id
                && $event->tableId === $table->id
                && $event->status === Table::STATUS_OCCUPIED;
        });
    }

    /** @test */
    public function table_status_unchanged_update_does_not_dispatch_event(): void
    {
        Event::fake([RestaurantTablesUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $table = $ctx['table'];

        // Actualizar sin cambiar el status
        $table->update(['capacity' => 6]);

        Event::assertNotDispatched(RestaurantTablesUpdated::class);
    }

    // -----------------------------------------------------------------------
    // Integridad del payload del evento
    // -----------------------------------------------------------------------

    /** @test */
    public function orders_updated_event_contains_correct_restaurant_and_order_ids(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        $ctx = $this->makeRestaurantContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'pending',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
        ]);

        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'confirmed']);

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) use ($ctx, $order) {
            return (int) $event->restaurantId === (int) $ctx['restaurant']->id
                && (int) $event->orderId === (int) $order->id;
        });
    }
}
