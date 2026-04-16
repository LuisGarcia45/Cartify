<?php

namespace Tests\Feature;

use App\Livewire\PaymentsPanel;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\OrderItem;
use App\Models\OrderPromotion;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use App\Services\OrderPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_basic_user_can_view_payments_tab_and_collect_a_delivered_order(): void
    {
        [$user, $restaurant, $table, $order] = $this->paymentContext();

        $response = $this->actingAs($user)->get(route('payments.index'));

        $response->assertOk();
        $response->assertSee('Cobros');
        $response->assertSee($order->order_number);
        $response->assertSee('Mesa '.$table->number);

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), [
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('payments.index'));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame('cash', $order->fresh()->payment_method);
        $this->assertSame($user->id, $order->fresh()->collected_by_user_id);
        $this->assertSame('available', $table->fresh()->status);
    }

    public function test_receipt_requires_paid_order_and_renders_after_collection(): void
    {
        [$user, $restaurant, $table, $order] = $this->paymentContext();

        $this->actingAs($user)
            ->get(route('payments.receipt', $order))
            ->assertRedirect(route('payments.index'));

        $order->markAsPaid($user->id, 'cash');

        $response = $this->actingAs($user)->get(route('payments.receipt', $order));

        $response->assertOk();
        $response->assertSee($restaurant->name);
        $response->assertSee(ltrim($order->order_number, '#'));
        $response->assertSee('Comprobante de pago interno');
        $response->assertSee('EFECTIVO');
        $response->assertSee(strtoupper($user->name));
    }

    public function test_receipt_and_payments_panel_show_discount_breakdown(): void
    {
        [$user, $restaurant, $table, $order] = $this->paymentContext(withDiscount: true);

        $response = $this->actingAs($user)->get(route('payments.index'));

        $response->assertOk();
        $response->assertSee('Cliente frecuente');
        $response->assertSee('Descuento');
        $response->assertSee('43.20');

        $order->markAsPaid($user->id, 'cash');

        $receipt = $this->actingAs($user)->get(route('payments.receipt', $order));

        $receipt->assertOk();
        $receipt->assertSee('Cliente frecuente');
        $receipt->assertSee('Beneficio por recompra');
        $receipt->assertSee('43.20');
    }

    public function test_receipt_and_payments_panel_keep_historical_item_name_after_product_deletion(): void
    {
        [$user, , , $order] = $this->paymentContext();

        $product = $order->items()->firstOrFail()->product;
        $product->delete();

        $panel = Livewire::actingAs($user)
            ->test(PaymentsPanel::class)
            ->assertSee('Lomo saltado');

        $order->markAsPaid($user->id, 'cash');

        $receipt = $this->actingAs($user)->get(route('payments.receipt', $order));

        $receipt->assertOk();
        $receipt->assertSee('Lomo saltado');
    }

    public function test_payments_panel_and_receipt_render_with_legacy_order_items_schema_without_item_name(): void
    {
        [$user, $restaurant, $table, $order] = $this->paymentContext();

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('item_name');
        });
        OrderItem::forgetItemNameColumnCache();

        try {
            Livewire::actingAs($user)
                ->test(PaymentsPanel::class)
                ->assertSee($order->order_number)
                ->assertSee('Lomo saltado');

            $order->markAsPaid($user->id, 'cash');

            $receipt = $this->actingAs($user)->get(route('payments.receipt', $order));

            $receipt->assertOk();
            $receipt->assertSee('Lomo saltado');
            $receipt->assertSee($restaurant->name);
            $receipt->assertSee('SALON / MESA : '.$table->number);
        } finally {
            OrderItem::forgetItemNameColumnCache();
        }
    }

    public function test_payments_panel_collects_without_full_page_reload(): void
    {
        [$user, , $table, $order] = $this->paymentContext();

        Livewire::actingAs($user)
            ->test(PaymentsPanel::class)
            ->set('selectedPaymentMethods.'.$order->id, 'cash')
            ->call('collectPayment', $order->id)
            ->assertSet('lastCollectedOrderId', $order->id);

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('cash', $order->fresh()->payment_method);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertSame('available', $table->fresh()->status);
    }

    public function test_collecting_a_paid_order_does_not_free_a_table_with_another_active_order(): void
    {
        [$user, $restaurant, $table, $order] = $this->paymentContext();

        Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'order_number' => '#PEND-2',
            'status' => 'pending',
            'subtotal_before_discounts' => 18.00,
            'discount_total' => 0.00,
            'total' => 18.00,
        ]);

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), [
                'payment_method' => 'cash',
            ])
            ->assertRedirect(route('payments.index'));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('occupied', $table->fresh()->status);
    }

    public function test_order_routes_cannot_close_an_order_outside_the_payments_flow(): void
    {
        [$user, , , $order] = $this->paymentContext();

        // 'paid' is no longer a valid value in the status update validation list;
        // the controller now returns a validation error instead of a special redirect.
        $this->actingAs($user)
            ->patch(route('orders.update-status', $order), [
                'status' => 'paid',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertNull($order->fresh()->payment_method);

        // The dedicated mark-as-paid shortcut still redirects to the payments panel.
        $this->actingAs($user)
            ->patch(route('orders.mark-paid', $order))
            ->assertRedirect(route('payments.index'));

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertNull($order->fresh()->payment_method);
    }

    public function test_order_routes_reject_invalid_status_sequences(): void
    {
        [$user, $restaurant, $table] = $this->paymentContext();

        $pendingOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'subtotal_before_discounts' => 32.00,
            'discount_total' => 0.00,
            'total' => 32.00,
        ]);

        // Jumping states (pending → delivered) is rejected by the domain model.
        $this->actingAs($user)
            ->from(route('orders.index'))
            ->patch(route('orders.update-status', $pendingOrder), [
                'status' => 'delivered',
            ])
            ->assertRedirect(route('orders.index'))
            ->assertSessionHasErrors('error');

        $this->assertSame('pending', $pendingOrder->fresh()->status);
    }

    public function test_payments_panel_uses_local_timezone_boundaries_for_paid_today(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-03 12:00:00', config('app.timezone')));

        try {
            $user = User::factory()->basic()->create();
            $restaurant = Restaurant::factory()->create([
                'user_id' => $user->id,
                'slug' => 'payments-timezone-demo',
            ]);

            $table = Table::create([
                'restaurant_id' => $restaurant->id,
                'number' => '11',
                'status' => 'available',
                'capacity' => 4,
            ]);

            $includedPaidAt = Carbon::parse('2026-04-03 00:30:00', config('app.timezone'))->utc();
            $excludedPaidAt = Carbon::parse('2026-04-02 23:30:00', config('app.timezone'))->utc();

            Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'order_number' => '#LOCAL',
                'status' => 'paid',
                'total' => 20.00,
                'created_at' => $includedPaidAt->copy()->subMinutes(20),
                'paid_at' => $includedPaidAt,
                'payment_method' => 'cash',
                'collected_by_user_id' => $user->id,
            ]);

            Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'order_number' => '#PREV',
                'status' => 'paid',
                'total' => 18.00,
                'created_at' => $excludedPaidAt->copy()->subMinutes(20),
                'paid_at' => $excludedPaidAt,
                'payment_method' => 'cash',
                'collected_by_user_id' => $user->id,
            ]);

            Livewire::actingAs($user)
                ->test(PaymentsPanel::class)
                ->assertSee('#LOCAL')
                ->assertDontSee('#PREV');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_professional_user_can_apply_and_revoke_discount_from_payments_panel(): void
    {
        [$user, , , $order] = $this->paymentContext(user: User::factory()->professional()->create());

        $component = Livewire::actingAs($user)
            ->test(PaymentsPanel::class)
            ->set('discountNames.'.$order->id, 'Cortesia de caja')
            ->set('discountTypes.'.$order->id, OrderDiscount::TYPE_PERCENTAGE)
            ->set('discountValues.'.$order->id, '10')
            ->set('discountReasons.'.$order->id, 'Incidencia en servicio')
            ->call('applyDiscount', $order->id)
            ->assertHasNoErrors();

        $discount = OrderDiscount::query()
            ->where('order_id', $order->id)
            ->where('name', 'Cortesia de caja')
            ->first();

        $this->assertNotNull($discount);
        $this->assertSame(6.4, (float) $discount->amount);
        $this->assertSame(57.6, (float) $order->fresh()->total);

        $component
            ->set('revocationReasons.'.$discount->id, 'Cliente cambio de metodo de pago')
            ->call('revokeDiscount', $order->id, $discount->id)
            ->assertHasNoErrors();

        $discount->refresh();

        $this->assertNotNull($discount->revoked_at);
        $this->assertSame('Cliente cambio de metodo de pago', $discount->revocation_reason);
        $this->assertSame($user->id, $discount->revoked_by_user_id);
        $this->assertSame(64.0, (float) $order->fresh()->total);
    }

    public function test_revoking_a_discount_with_a_stale_model_does_not_overwrite_existing_revocation_metadata(): void
    {
        $firstUser = User::factory()->professional()->create();
        $secondUser = User::factory()->professional()->create();

        [$user, , , $order] = $this->paymentContext(user: $firstUser);

        $pricing = app(OrderPricingService::class);
        $discount = $pricing->applyManualDiscount($order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']), [
            'name' => 'Cortesia puntual',
            'type' => OrderDiscount::TYPE_FIXED,
            'value' => 5,
            'reason' => 'Primera revocacion',
        ], $firstUser->id);

        $staleDiscount = OrderDiscount::query()->findOrFail($discount->id);

        $pricing->revokeDiscount(
            $order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']),
            $discount->fresh(),
            'Mantener precio original',
            $firstUser->id,
        );

        $pricing->revokeDiscount(
            $order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']),
            $staleDiscount,
            'Intento tardio',
            $secondUser->id,
        );

        $discount->refresh();
        $order->refresh();

        $this->assertNotNull($discount->revoked_at);
        $this->assertSame('Mantener precio original', $discount->revocation_reason);
        $this->assertSame($firstUser->id, $discount->revoked_by_user_id);
        $this->assertSame(64.0, (float) $order->total);
    }

    public function test_basic_user_cannot_apply_discount_from_payments_panel(): void
    {
        [$user, , , $order] = $this->paymentContext();

        Livewire::actingAs($user)
            ->test(PaymentsPanel::class)
            ->set('discountTypes.'.$order->id, OrderDiscount::TYPE_FIXED)
            ->set('discountValues.'.$order->id, '5')
            ->set('discountReasons.'.$order->id, 'No deberia permitirse')
            ->call('applyDiscount', $order->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('order_discounts', [
            'order_id' => $order->id,
            'reason' => 'No deberia permitirse',
        ]);
        $this->assertSame(64.0, (float) $order->fresh()->total);
    }

    public function test_revoking_an_automatic_discount_does_not_replace_it_with_another_automatic_rule(): void
    {
        $user = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'payments-auto-demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '5',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'General 10%',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_ORDER,
            'discount_type' => OrderDiscount::TYPE_PERCENTAGE,
            'discount_value' => 10.00,
            'minimum_order_subtotal' => 0,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Cheesecake -5',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $product->id,
            'discount_type' => OrderDiscount::TYPE_FIXED,
            'discount_value' => 5.00,
            'minimum_order_subtotal' => 0,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'subtotal_before_discounts' => 30.00,
            'discount_total' => 0.00,
            'total' => 30.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 15.00,
            'subtotal' => 30.00,
            'notes' => null,
        ]);

        app(OrderPricingService::class)->syncOrderTotals($order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']));

        $automaticDiscount = $order->fresh()->allDiscounts()->where('is_automatic', true)->first();

        $this->assertNotNull($automaticDiscount);
        $this->assertSame('Cheesecake -5', $automaticDiscount->name);
        $this->assertSame(20.0, (float) $order->fresh()->total);

        Livewire::actingAs($user)
            ->test(PaymentsPanel::class)
            ->set('revocationReasons.'.$automaticDiscount->id, 'Se respeta el precio final acordado en caja')
            ->call('revokeDiscount', $order->id, $automaticDiscount->id)
            ->assertHasNoErrors();

        $order->refresh();

        $this->assertSame(30.0, (float) $order->total);
        $this->assertSame(0.0, (float) $order->discount_total);
        $this->assertNotNull($order->automatic_pricing_locked_at);
        $this->assertSame($user->id, $order->automatic_pricing_locked_by_user_id);
        $this->assertSame('Se respeta el precio final acordado en caja', $order->automatic_pricing_lock_reason);
        $this->assertSame(0, $order->allDiscounts()->where('is_automatic', true)->whereNull('revoked_at')->count());
        $this->assertSame(1, $order->allDiscounts()->where('is_automatic', true)->whereNotNull('revoked_at')->count());
        $this->assertDatabaseMissing('order_discounts', [
            'order_id' => $order->id,
            'name' => 'General 10%',
            'revoked_at' => null,
        ]);
    }

    public function test_payments_panel_reloads_orders_after_switching_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'payments-a']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'payments-b']);
        $tableA = Table::create([
            'restaurant_id' => $restaurantA->id,
            'number' => '1',
            'status' => 'occupied',
            'capacity' => 4,
        ]);
        $tableB = Table::create([
            'restaurant_id' => $restaurantB->id,
            'number' => '2',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $orderA = Order::create([
            'restaurant_id' => $restaurantA->id,
            'table_id' => $tableA->id,
            'order_number' => '#PAY-A',
            'status' => 'delivered',
            'subtotal_before_discounts' => 20,
            'discount_total' => 0,
            'total' => 20,
        ]);

        $orderB = Order::create([
            'restaurant_id' => $restaurantB->id,
            'table_id' => $tableB->id,
            'order_number' => '#PAY-B',
            'status' => 'delivered',
            'subtotal_before_discounts' => 25,
            'discount_total' => 0,
            'total' => 25,
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(PaymentsPanel::class);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        $instance->refreshPanel();

        $this->assertSame([$orderB->id], $instance->payableOrders->pluck('id')->all());
        $this->assertNotSame([$orderA->id], $instance->payableOrders->pluck('id')->all());
    }

    /**
     * @return array{0: User, 1: Restaurant, 2: Table, 3: Order}
     */
    private function paymentContext(bool $withDiscount = false, ?User $user = null): array
    {
        $user ??= User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'payments-demo',
            'name' => 'Caja Demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'General',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lomo saltado',
            'description' => null,
            'price' => $withDiscount ? 24.00 : 32.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '7',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'subtotal_before_discounts' => $withDiscount ? 48.00 : 64.00,
            'discount_total' => $withDiscount ? 4.80 : 0.00,
            'total' => $withDiscount ? 43.20 : 64.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => $withDiscount ? 24.00 : 32.00,
            'subtotal' => $withDiscount ? 48.00 : 64.00,
            'notes' => null,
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

        return [$user, $restaurant, $table, $order];
    }
}