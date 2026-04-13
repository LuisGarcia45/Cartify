<?php

namespace Tests\Feature;

use App\Livewire\OrderDetail;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class OrderDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_detail_page_renders_livewire_component(): void
    {
        [$user, $order] = $this->orderContext();

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeLivewire('order-detail');
    }

    public function test_order_detail_refreshes_when_order_changes(): void
    {
        [$user, $order] = $this->orderContext();

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->tap(function () use ($order) {
                $order->markAsPreparing();
            })
            ->call('refreshOrder')
            ->assertSee('Preparando');
    }

    public function test_order_detail_can_update_status_without_full_page_reload(): void
    {
        [$user, $order] = $this->orderContext();

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->call('updateStatus', 'preparing')
            ->assertSee('Preparando');

        $this->assertSame('preparing', $order->fresh()->status);
    }

    public function test_order_detail_can_cancel_without_full_page_reload(): void
    {
        [$user, $order] = $this->orderContext();

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->call('cancelOrder')
            ->assertSee('Orden cancelada');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('available', $order->table->fresh()->status);
    }

    public function test_order_detail_does_not_allow_paid_transition_outside_payments_flow(): void
    {
        [$user, $order] = $this->orderContext();

        $order->markAsPreparing();
        $order->markAsReady();
        $order->markAsDelivered();

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->call('updateStatus', 'paid');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertNull($order->fresh()->payment_method);
    }

    public function test_order_detail_does_not_allow_skipping_the_status_sequence(): void
    {
        [$user, $order] = $this->orderContext();

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->call('updateStatus', 'delivered');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_order_detail_shows_discount_breakdown(): void
    {
        [$user, $order] = $this->orderContext(withDiscount: true);

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->assertSee('Descuentos aplicados')
            ->assertSee('Cliente frecuente')
            ->assertSee('Beneficio por recompra')
            ->assertSee('43.20');
    }

    public function test_order_detail_keeps_historical_item_name_after_product_deletion(): void
    {
        [$user, $order] = $this->orderContext();

        $order->items()->firstOrFail()->product->delete();

        Livewire::actingAs($user)
            ->test(OrderDetail::class, ['orderId' => $order->id])
            ->assertSee('Seco de res');
    }

    public function test_order_detail_rejects_stale_order_after_switching_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $user->id]);
        $restaurantB = Restaurant::factory()->create(['user_id' => $user->id]);
        $category = Category::create([
            'restaurant_id' => $restaurantA->id,
            'name' => 'General',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Seco de res',
            'description' => null,
            'price' => 25.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);
        $table = Table::create([
            'restaurant_id' => $restaurantA->id,
            'number' => '9',
            'status' => 'occupied',
            'capacity' => 4,
        ]);
        $order = Order::create([
            'restaurant_id' => $restaurantA->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'subtotal_before_discounts' => 25.00,
            'discount_total' => 0,
            'total' => 25.00,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 25.00,
            'subtotal' => 25.00,
            'notes' => null,
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(OrderDetail::class, ['orderId' => $order->id]);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        try {
            $instance->refreshOrder();
            $this->fail('Expected stale order detail component to abort.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }
    }

    private function orderContext(bool $withDiscount = false): array
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'General',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Seco de res',
            'description' => null,
            'price' => $withDiscount ? 24.00 : 25.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '9',
            'status' => 'occupied',
            'capacity' => 4,
        ]);
        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'subtotal_before_discounts' => $withDiscount ? 48.00 : 25.00,
            'discount_total' => $withDiscount ? 4.80 : 0.00,
            'total' => $withDiscount ? 43.20 : 25.00,
            'notes' => 'Sin cebolla',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => $withDiscount ? 2 : 1,
            'unit_price' => $withDiscount ? 24.00 : 25.00,
            'subtotal' => $withDiscount ? 48.00 : 25.00,
            'notes' => 'Poco picante',
        ]);

        if ($withDiscount) {
            OrderDiscount::create([
                'order_id' => $order->id,
                'name' => 'Cliente frecuente',
                'type' => 'percentage',
                'value' => 10.00,
                'amount' => 4.80,
                'reason' => 'Beneficio por recompra',
                'applied_by_user_id' => $user->id,
                'is_automatic' => false,
            ]);
        }

        return [$user, $order];
    }
}