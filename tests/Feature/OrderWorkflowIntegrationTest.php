<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderActionLog;
use App\Models\OrderDiscount;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas de integración del flujo completo de pedidos.
 *
 * Verifica la consistencia de estado entre módulos (pedidos ↔ mesas ↔ pagos)
 * a lo largo de todo el ciclo de vida, incluyendo rutas de fallo que no
 * deben dejar datos inconsistentes.
 */
class OrderWorkflowIntegrationTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeContext(): array
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'workflow-' . uniqid(),
        ]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Platos',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Arroz con leche',
            'price' => 12.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        return compact('owner', 'restaurant', 'category', 'product', 'table');
    }

    private function createOrderAtStatus(array $ctx, string $status): Order
    {
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => $status,
            'subtotal_before_discounts' => 24.00,
            'discount_total' => 0.00,
            'total' => 24.00,
            'confirmed_at' => in_array($status, ['confirmed', 'preparing', 'ready', 'delivered']) ? now() : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $ctx['product']->id,
            'quantity' => 2,
            'unit_price' => 12.00,
            'subtotal' => 24.00,
        ]);

        return $order;
    }

    // -----------------------------------------------------------------------
    // Ciclo de vida completo: pending → paid
    // -----------------------------------------------------------------------

    /** @test */
    public function full_order_lifecycle_succeeds_and_releases_table(): void
    {
        $ctx = $this->makeContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = $this->createOrderAtStatus($ctx, 'pending');

        // pending → confirmed
        $order->safeTransitionTo('confirmed', $ctx['owner']->id);
        $this->assertSame('confirmed', $order->fresh()->status);

        // confirmed → preparing
        $order->safeTransitionTo('preparing', $ctx['owner']->id);
        $this->assertSame('preparing', $order->fresh()->status);

        // preparing → ready
        $order->safeTransitionTo('ready', $ctx['owner']->id);
        $this->assertSame('ready', $order->fresh()->status);

        // ready → delivered
        $order->safeTransitionTo('delivered', $ctx['owner']->id);
        $this->assertSame('delivered', $order->fresh()->status);

        // delivered → paid (vía markAsPaid)
        $order->markAsPaid($ctx['owner']->id, 'cash');
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame('cash', $order->fresh()->payment_method);
        $this->assertSame(Table::STATUS_AVAILABLE, $ctx['table']->fresh()->status);
    }

    /** @test */
    public function order_via_http_follows_correct_status_sequence(): void
    {
        $ctx = $this->makeContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = $this->createOrderAtStatus($ctx, 'pending');

        // pending → confirmed vía HTTP
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame('confirmed', $order->fresh()->status);

        // confirmed → preparing
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order->fresh()), ['status' => 'preparing'])
            ->assertRedirect();
        $this->assertSame('preparing', $order->fresh()->status);

        // preparing → ready
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order->fresh()), ['status' => 'ready'])
            ->assertRedirect();
        $this->assertSame('ready', $order->fresh()->status);

        // ready → delivered
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order->fresh()), ['status' => 'delivered'])
            ->assertRedirect();
        $this->assertSame('delivered', $order->fresh()->status);

        // delivered → paid vía payments.collect
        $this->actingAs($ctx['owner'])
            ->patch(route('payments.collect', $order->fresh()), ['payment_method' => 'yape'])
            ->assertRedirect(route('payments.index'));
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(Table::STATUS_AVAILABLE, $ctx['table']->fresh()->status);
    }

    // -----------------------------------------------------------------------
    // Imposibilidad de saltar estados
    // -----------------------------------------------------------------------

    /** @test */
    public function cannot_skip_from_pending_to_ready(): void
    {
        $ctx = $this->makeContext();
        $order = $this->createOrderAtStatus($ctx, 'pending');

        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'ready'])
            ->assertSessionHasErrors('error');

        $this->assertSame('pending', $order->fresh()->status);
    }

    /** @test */
    public function cannot_skip_from_pending_to_delivered(): void
    {
        $ctx = $this->makeContext();
        $order = $this->createOrderAtStatus($ctx, 'pending');

        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'delivered'])
            ->assertSessionHasErrors('error');

        $this->assertSame('pending', $order->fresh()->status);
    }

    /** @test */
    public function cannot_move_backwards_from_preparing_to_pending(): void
    {
        $ctx = $this->makeContext();
        $order = $this->createOrderAtStatus($ctx, 'preparing');

        // 'pending' is not in the allowed HTTP transitions (validated at controller level)
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.update-status', $order), ['status' => 'pending'])
            ->assertSessionHasErrors('status');

        $this->assertSame('preparing', $order->fresh()->status);
    }

    /** @test */
    public function safe_transition_to_throws_when_reverting_state(): void
    {
        $ctx = $this->makeContext();
        $order = $this->createOrderAtStatus($ctx, 'preparing');

        // At the domain level, safeTransitionTo raises a DomainException for invalid transitions
        $this->expectException(\DomainException::class);
        $order->safeTransitionTo('pending');
    }

    // -----------------------------------------------------------------------
    // Consistencia de datos en cancelación
    // -----------------------------------------------------------------------

    /** @test */
    public function cancelled_order_has_no_payment_data(): void
    {
        $ctx = $this->makeContext();
        $order = $this->createOrderAtStatus($ctx, 'pending');

        $order->safeTransitionTo('cancelled');

        $fresh = $order->fresh();
        $this->assertSame('cancelled', $fresh->status);
        $this->assertNull($fresh->paid_at, 'Orden cancelada no debe tener paid_at.');
        $this->assertNull($fresh->payment_method, 'Orden cancelada no debe tener método de pago.');
        $this->assertNull($fresh->collected_by_user_id, 'Orden cancelada no debe tener cobrador.');
    }

    /** @test */
    public function cancelled_order_cannot_be_paid(): void
    {
        $ctx = $this->makeContext();
        $order = $this->createOrderAtStatus($ctx, 'pending');

        $order->safeTransitionTo('cancelled');

        $this->expectException(\DomainException::class);
        $order->markAsPaid($ctx['owner']->id, 'cash');
    }

    /** @test */
    public function cancelled_order_via_http_cannot_be_paid(): void
    {
        $ctx = $this->makeContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = $this->createOrderAtStatus($ctx, 'pending');

        // Cancelar vía HTTP
        $this->actingAs($ctx['owner'])
            ->patch(route('orders.cancel', $order))
            ->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);

        // Intentar cobrar → debe fallar
        $this->actingAs($ctx['owner'])
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()->paid_at);
    }

    // -----------------------------------------------------------------------
    // Estado de la mesa sigue al pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function table_state_is_consistent_throughout_order_lifecycle(): void
    {
        $ctx = $this->makeContext();
        $this->assertSame(Table::STATUS_AVAILABLE, $ctx['table']->fresh()->status);

        // Crear pedido → mesa ocupada
        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 2],
                ],
            ]
        )->assertStatus(200);

        $order = Order::where('restaurant_id', $ctx['restaurant']->id)->first();
        $this->assertSame(Table::STATUS_OCCUPIED, $ctx['table']->fresh()->status);

        // Transiciones de estado sin cambio en la mesa
        foreach (['confirmed', 'preparing', 'ready', 'delivered'] as $status) {
            $order->safeTransitionTo($status, $ctx['owner']->id);
            $this->assertSame(Table::STATUS_OCCUPIED, $ctx['table']->fresh()->status,
                "La mesa debe seguir ocupada en estado: $status");
        }

        // Pagar → mesa libre
        $order->markAsPaid($ctx['owner']->id, 'cash');
        $this->assertSame(Table::STATUS_AVAILABLE, $ctx['table']->fresh()->status);
    }

    // -----------------------------------------------------------------------
    // Integridad de datos en fallo de creación
    // -----------------------------------------------------------------------

    /** @test */
    public function no_orphan_items_exist_when_order_creation_fails(): void
    {
        $ctx = $this->makeContext();

        // Forzar fallo: mesa con pedido activo
        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $itemsBefore = OrderItem::count();

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        )->assertStatus(422);

        $this->assertSame($itemsBefore, OrderItem::count(),
            'No deben existir ítems huérfanos después de un fallo de creación.');
    }

    /** @test */
    public function no_orphan_discounts_when_order_fails_mid_creation(): void
    {
        $ctx = $this->makeContext();

        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $discountsBefore = OrderDiscount::count();

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        )->assertStatus(422);

        $this->assertSame($discountsBefore, OrderDiscount::count(),
            'No deben quedar descuentos huérfanos.');
    }

    // -----------------------------------------------------------------------
    // Trazabilidad en el audit trail
    // -----------------------------------------------------------------------

    /** @test */
    public function every_status_transition_generates_an_action_log_entry(): void
    {
        $ctx = $this->makeContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = $this->createOrderAtStatus($ctx, 'pending');

        $transitions = ['confirmed', 'preparing', 'ready', 'delivered'];

        foreach ($transitions as $status) {
            $order->safeTransitionTo($status, $ctx['owner']->id);
        }

        $order->markAsPaid($ctx['owner']->id, 'cash');

        $statusLogs = OrderActionLog::where('order_id', $order->id)
            ->where('action', OrderActionLog::ACTION_STATUS_CHANGED)
            ->count();

        $paymentLogs = OrderActionLog::where('order_id', $order->id)
            ->where('action', OrderActionLog::ACTION_PAYMENT_COLLECTED)
            ->count();

        $this->assertSame(count($transitions), $statusLogs,
            'Debe existir un log por cada transición de estado.');
        $this->assertSame(1, $paymentLogs,
            'Debe existir exactamente un log de cobro.');
    }

    /** @test */
    public function audit_log_records_who_performed_each_action(): void
    {
        $ctx = $this->makeContext();
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);
        $order = $this->createOrderAtStatus($ctx, 'pending');

        $order->safeTransitionTo('confirmed', $ctx['owner']->id);

        $log = OrderActionLog::where('order_id', $order->id)
            ->where('action', OrderActionLog::ACTION_STATUS_CHANGED)
            ->latest()
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($ctx['owner']->id, $log->user_id);
    }
}
