<?php

namespace Tests\Feature;

use App\Livewire\PaymentsPanel;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderActionLog;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderAuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_changes_are_logged_with_operator_and_branch_context(): void
    {
        [$user, $restaurant, $order] = $this->orderContext();

        Livewire::actingAs($user)
            ->test('order-detail', ['orderId' => $order->id])
            ->call('updateStatus', 'preparing')
            ->assertSee('Auditoria operativa');

        $this->assertDatabaseHas('order_action_logs', [
            'restaurant_id' => $restaurant->id,
            'order_id' => $order->id,
            'user_id' => $user->id,
            'action' => OrderActionLog::ACTION_STATUS_CHANGED,
            'from_status' => 'confirmed',
            'to_status' => 'preparing',
        ]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Cambio el estado de Confirmada a Preparando.', false)
            ->assertSee($restaurant->name, false)
            ->assertSee($user->name, false);
    }

    public function test_payment_collection_is_logged_and_exposed_in_payments_surface(): void
    {
        [$user, $restaurant, $order] = $this->deliveredOrderContext();

        Livewire::actingAs($user)
            ->test(PaymentsPanel::class)
            ->set('selectedPaymentMethods.'.$order->id, 'cash')
            ->call('collectPayment', $order->id)
            ->assertSee('Cobro registrado');

        $this->assertDatabaseHas('order_action_logs', [
            'restaurant_id' => $restaurant->id,
            'order_id' => $order->id,
            'user_id' => $user->id,
            'action' => OrderActionLog::ACTION_PAYMENT_COLLECTED,
            'from_status' => 'delivered',
            'to_status' => 'paid',
        ]);

        $this->actingAs($user)
            ->get(route('payments.index'))
            ->assertOk()
            ->assertSee('Ultimo registro: Registro el cobro y cerro la cuenta por Efectivo.', false);
    }

    private function orderContext(): array
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Carta',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Arroz chaufa',
            'description' => null,
            'price' => 22.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '10',
            'status' => 'occupied',
            'capacity' => 4,
        ]);
        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'subtotal_before_discounts' => 22.00,
            'discount_total' => 0.00,
            'total' => 22.00,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 22.00,
            'subtotal' => 22.00,
            'notes' => null,
        ]);

        return [$user, $restaurant, $order];
    }

    private function deliveredOrderContext(): array
    {
        [$user, $restaurant, $order] = $this->orderContext();

        $order->markAsPreparing();
        $order->markAsReady();
        $order->markAsDelivered();

        return [$user, $restaurant, $order->fresh()];
    }
}