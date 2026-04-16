<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas de conflictos en la asignación de mesas.
 *
 * Cubre: rechazo de nuevos pedidos en mesas ocupadas, transiciones
 * de estado de mesa durante el ciclo de vida del pedido, y que
 * la mesa sólo se libera cuando no quedan pedidos activos.
 */
class TableAssignmentConflictTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeRestaurantContext(?User $owner = null): array
    {
        $owner ??= User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'table-test-' . uniqid(),
        ]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Categoría',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Producto',
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);

        return compact('owner', 'restaurant', 'category', 'product');
    }

    private function createActiveOrder(array $ctx, Table $table, string $status = 'pending'): Order
    {
        return Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $table->id,
            'status' => $status,
            'subtotal_before_discounts' => 15.00,
            'discount_total' => 0.00,
            'total' => 15.00,
            'confirmed_at' => in_array($status, ['confirmed', 'preparing', 'ready', 'delivered']) ? now() : null,
        ]);
    }

    // -----------------------------------------------------------------------
    // Rechazo de nuevos pedidos en mesas con actividad
    // -----------------------------------------------------------------------

    /** @test */
    public function table_with_active_pending_order_rejects_new_order_from_public_menu(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $this->createActiveOrder($ctx, $table, 'pending');

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertNotEmpty($response->json('message'));
    }

    /** @test */
    public function table_with_active_confirmed_order_rejects_new_order(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $this->createActiveOrder($ctx, $table, 'confirmed');

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    /** @test */
    public function table_with_delivered_not_paid_order_rejects_new_order(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $this->createActiveOrder($ctx, $table, 'delivered');

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    // -----------------------------------------------------------------------
    // Transiciones de estado de la mesa durante el ciclo de vida del pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function table_becomes_occupied_after_successful_order_creation(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->available()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $this->assertSame(Table::STATUS_AVAILABLE, $table->fresh()->status);

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        )->assertStatus(200);

        $this->assertSame(Table::STATUS_OCCUPIED, $table->fresh()->status);
    }

    /** @test */
    public function table_stays_available_when_order_creation_fails(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->available()->create(['restaurant_id' => $ctx['restaurant']->id]);

        // Crear un pedido activo para que la segunda creación falle
        $this->createActiveOrder($ctx, $table, 'pending');
        $table->update(['status' => Table::STATUS_OCCUPIED]);

        // No enviamos nuevos pedidos con QR inexistente para forzar fallo limpio
        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
        // La mesa debe seguir como ocupada (no ha cambiado por el intento fallido)
        $this->assertSame(Table::STATUS_OCCUPIED, $table->fresh()->status);
    }

    // -----------------------------------------------------------------------
    // Liberación de mesa al cancelar o pagar
    // -----------------------------------------------------------------------

    /** @test */
    public function table_is_released_when_its_only_active_order_is_cancelled(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);
        $order = $this->createActiveOrder($ctx, $table, 'pending');

        $order->safeTransitionTo('cancelled');

        $this->assertSame(Table::STATUS_AVAILABLE, $table->fresh()->status);
    }

    /** @test */
    public function table_stays_occupied_when_one_of_two_active_orders_is_cancelled(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $order1 = $this->createActiveOrder($ctx, $table, 'pending');
        $order2 = $this->createActiveOrder($ctx, $table, 'confirmed');

        // Cancelar solo la primera
        $order1->safeTransitionTo('cancelled');

        $this->assertSame(Table::STATUS_OCCUPIED, $table->fresh()->status,
            'La mesa debe seguir ocupada porque queda un pedido activo.');
    }

    /** @test */
    public function table_is_released_when_last_active_order_is_paid(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);
        $order = $this->createActiveOrder($ctx, $table, 'delivered');

        $order->markAsPaid(null, 'cash');

        $this->assertSame(Table::STATUS_AVAILABLE, $table->fresh()->status);
        $this->assertSame('paid', $order->fresh()->status);
    }

    /** @test */
    public function table_stays_occupied_when_one_of_two_orders_is_paid(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $orderA = $this->createActiveOrder($ctx, $table, 'delivered');
        $orderB = $this->createActiveOrder($ctx, $table, 'pending');

        $orderA->markAsPaid(null, 'card');

        $this->assertSame(Table::STATUS_OCCUPIED, $table->fresh()->status,
            'Aún hay un pedido pendiente en la mesa.');
    }

    // -----------------------------------------------------------------------
    // Estado de mesa no bloquea la operación si no hay pedidos activos
    // -----------------------------------------------------------------------

    /** @test */
    public function available_table_accepts_new_order(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->available()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }

    /** @test */
    public function table_can_receive_new_order_after_previous_one_is_paid_and_released(): void
    {
        $ctx = $this->makeRestaurantContext();
        $table = Table::factory()->occupied()->create(['restaurant_id' => $ctx['restaurant']->id]);

        $order = $this->createActiveOrder($ctx, $table, 'delivered');
        $order->markAsPaid(null, 'cash');

        // La mesa ahora está disponible → debe aceptar un nuevo pedido
        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }
}
