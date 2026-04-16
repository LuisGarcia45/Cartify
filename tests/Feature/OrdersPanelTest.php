<?php

namespace Tests\Feature;

use App\Livewire\OrdersPanel;
use Carbon\Carbon;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Config;
use Livewire\Livewire;
use Tests\TestCase;

class OrdersPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_panel_can_cancel_an_active_order_from_the_list(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 35.00,
        ]);

        $table->markAsOccupied();

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('requestCancel', $order->id)
            ->assertSet('confirmCancelOrderId', $order->id)
            ->call('cancelOrder', $order->id)
            ->assertSet('confirmCancelOrderId', null);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('available', $table->fresh()->status);
    }

    public function test_orders_panel_does_not_cancel_paid_orders(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'paid',
            'total' => 22.00,
            'paid_at' => now(),
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('cancelOrder', $order->id)
            ->assertSet('confirmCancelOrderId', null);

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_orders_panel_does_not_cancel_already_cancelled_orders(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'cancelled',
            'total' => 22.00,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('cancelOrder', $order->id)
            ->assertSet('confirmCancelOrderId', null);

        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_orders_panel_does_not_allow_paid_transition_outside_payments_flow(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'total' => 22.00,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('updateStatus', $order->id, 'paid');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertNull($order->fresh()->payment_method);
    }

    public function test_orders_panel_does_not_allow_skipping_the_status_sequence(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'total' => 22.00,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('updateStatus', $order->id, 'delivered');

        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_orders_panel_editor_search_is_case_insensitive(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lomo Saltado',
            'description' => null,
            'price' => 28.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 28.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 28.00,
            'subtotal' => 28.00,
            'notes' => null,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('openEditor', $order->id)
            ->set('editorSearch', 'lomo')
            ->assertSee('Lomo Saltado');
    }

    public function test_orders_panel_still_loads_with_legacy_order_items_schema_without_item_name(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Ají de gallina',
            'description' => null,
            'price' => 21.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'order_number' => '#LEGACY-ORD',
            'status' => 'pending',
            'total' => 21.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 21.00,
            'subtotal' => 21.00,
            'notes' => null,
        ]);

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('item_name');
        });
        OrderItem::forgetItemNameColumnCache();

        try {
            Livewire::actingAs($user)
                ->test(OrdersPanel::class)
                ->assertSee('#LEGACY-ORD')
                ->call('openEditor', $order->id)
                ->assertSee('Ají de gallina');
        } finally {
            OrderItem::forgetItemNameColumnCache();
        }
    }

    public function test_orders_panel_can_edit_an_order_and_adjust_stock(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $trackedProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Ceviche clásico',
            'description' => null,
            'price' => 24.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 3,
        ]);

        $newProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Chicha morada',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 24.00,
            'notes' => 'Sin ají',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $trackedProduct->id,
            'quantity' => 1,
            'unit_price' => 24.00,
            'subtotal' => 24.00,
            'notes' => null,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('openEditor', $order->id)
            ->assertSet('editingOrderId', $order->id)
            ->call('updateEditableItemQuantity', 0, 3)
            ->call('addProductToEditor', $newProduct->id)
            ->set('editorNotes', 'Agregar cubiertos')
            ->call('saveOrderChanges')
            ->assertSet('editingOrderId', null);

        $order->refresh();

        $this->assertSame('Agregar cubiertos', $order->notes);
        $this->assertEquals(80.00, (float) $order->total);
        $this->assertSame(1, $trackedProduct->fresh()->stock_quantity);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $trackedProduct->id,
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $newProduct->id,
            'quantity' => 1,
        ]);
    }

    public function test_orders_panel_rejects_edit_when_stock_is_insufficient(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Tiradito',
            'description' => null,
            'price' => 26.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 1,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'total' => 26.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 26.00,
            'subtotal' => 26.00,
            'notes' => null,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('openEditor', $order->id)
            ->call('updateEditableItemQuantity', 0, 3)
            ->call('saveOrderChanges')
            ->assertSet('editingOrderId', $order->id)
            ->assertSee('Solo queda 1 unidad de Tiradito.');

        $this->assertSame(26.00, (float) $order->fresh()->total);
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_orders_panel_rejects_edit_when_order_was_delivered_after_editor_opened(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Arroz con pollo',
            'description' => null,
            'price' => 19.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 19.00,
            'notes' => 'Sin cambios',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 19.00,
            'subtotal' => 19.00,
            'notes' => null,
        ]);

        $component = Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('openEditor', $order->id)
            ->call('updateEditableItemQuantity', 0, 2)
            ->set('editorNotes', 'Intento tardío');

        $order->update([
            'status' => 'delivered',
        ]);

        $component
            ->call('saveOrderChanges')
            ->assertSet('editingOrderId', $order->id)
            ->assertHasErrors(['editor']);

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertSame('Sin cambios', $order->fresh()->notes);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    public function test_orders_panel_can_add_combo_from_editor_and_adjust_component_stock(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $main = Product::create([
            'category_id' => $category->id,
            'name' => 'Burger clásica',
            'description' => null,
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 5,
        ]);

        $drink = Product::create([
            'category_id' => $category->id,
            'name' => 'Refresco',
            'description' => null,
            'price' => 6.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 5,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo burger',
            'description' => null,
            'price' => 20.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->createMany([
            ['product_id' => $main->id, 'quantity' => 1, 'sort_order' => 1],
            ['product_id' => $drink->id, 'quantity' => 1, 'sort_order' => 2],
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 18.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $main->id,
            'quantity' => 1,
            'unit_price' => 18.00,
            'subtotal' => 18.00,
            'notes' => null,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('openEditor', $order->id)
            ->call('addComboToEditor', $combo->id)
            ->call('saveOrderChanges')
            ->assertSet('editingOrderId', null);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'combo_id' => $combo->id,
            'quantity' => 1,
        ]);
        $this->assertSame(4, $main->fresh()->stock_quantity);
        $this->assertSame(4, $drink->fresh()->stock_quantity);
        $this->assertSame(38.00, (float) $order->fresh()->total);
    }

    public function test_orders_panel_dispatches_audio_notification_only_for_created_broadcasts(): void
    {
        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 18.00,
        ]);

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('refreshOrders', ['action' => 'created', 'order_id' => $order->id])
            ->assertDispatched('new-order-received');

        Livewire::actingAs($user)
            ->test(OrdersPanel::class)
            ->call('refreshOrders', ['action' => 'edited', 'order_id' => $order->id])
            ->assertNotDispatched('new-order-received');
    }

    public function test_orders_panel_stats_use_local_timezone_boundaries_for_today(): void
    {
        Config::set('app.timezone', 'America/Lima');
        Carbon::setTestNow(Carbon::parse('2026-04-03 10:00:00', 'America/Lima'));

        [$user, $restaurant, $table, $category] = $this->restaurantContext();

        $includedOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'paid',
            'total' => 42.50,
            'subtotal_before_discounts' => 42.50,
            'discount_total' => 0,
        ]);
        $includedOrder->forceFill([
            'created_at' => Carbon::parse('2026-04-03 02:30:00', 'America/Lima')->utc(),
            'paid_at' => Carbon::parse('2026-04-03 02:35:00', 'America/Lima')->utc(),
        ])->saveQuietly();

        $excludedOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'paid',
            'total' => 99.90,
            'subtotal_before_discounts' => 99.90,
            'discount_total' => 0,
        ]);
        $excludedOrder->forceFill([
            'created_at' => Carbon::parse('2026-04-02 23:55:00', 'America/Lima')->utc(),
            'paid_at' => Carbon::parse('2026-04-02 23:59:00', 'America/Lima')->utc(),
        ])->saveQuietly();

        try {
            Livewire::actingAs($user)
                ->test(OrdersPanel::class)
                ->assertSet('stats.total_orders', 1)
                ->assertSet('stats.total_revenue', 42.5);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_orders_panel_reloads_orders_after_switching_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'orders-a']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'orders-b']);
        $tableA = Table::create([
            'restaurant_id' => $restaurantA->id,
            'number' => '1',
            'status' => 'available',
            'capacity' => 4,
        ]);
        $tableB = Table::create([
            'restaurant_id' => $restaurantB->id,
            'number' => '2',
            'status' => 'available',
            'capacity' => 4,
        ]);

        Order::create([
            'restaurant_id' => $restaurantA->id,
            'table_id' => $tableA->id,
            'order_number' => '#A-ORDER',
            'status' => 'pending',
            'total' => 20,
        ]);

        Order::create([
            'restaurant_id' => $restaurantB->id,
            'table_id' => $tableB->id,
            'order_number' => '#B-ORDER',
            'status' => 'pending',
            'total' => 25,
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(OrdersPanel::class);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        $instance->refreshOrders();

        $this->assertSame(['#B-ORDER'], $instance->orders->pluck('order_number')->all());
    }

    /**
     * @return array{0: User, 1: Restaurant, 2: Table, 3: Category}
     */
    private function restaurantContext(): array
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'orders-panel-demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'General',
            'sort_order' => 1,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '3',
            'status' => 'available',
            'capacity' => 4,
        ]);

        return [$user, $restaurant, $table, $category];
    }
}