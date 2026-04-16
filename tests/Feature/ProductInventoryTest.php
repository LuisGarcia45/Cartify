<?php

namespace Tests\Feature;

use App\Livewire\WaiterPanel;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\OrderPromotion;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Services\OrderPricingService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ProductInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_order_decrements_tracked_stock(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lomo saltado',
            'description' => 'Plato fuerte',
            'price' => 28.50,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 5,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_public_order_is_rejected_when_product_has_no_stock(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Causa limeña',
            'description' => 'Entrada',
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Causa limeña no tiene existencias.');
    }

    public function test_public_order_rejects_product_ids_from_another_restaurant_at_validation_time(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $foreignOwner = User::factory()->create();
        $foreignRestaurant = Restaurant::factory()->create([
            'user_id' => $foreignOwner->id,
            'slug' => 'foreign-products',
        ]);
        $foreignCategory = Category::create([
            'restaurant_id' => $foreignRestaurant->id,
            'name' => 'Ajeno',
            'sort_order' => 1,
        ]);
        $foreignProduct = Product::create([
            'category_id' => $foreignCategory->id,
            'name' => 'Producto ajeno',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'product_id' => $foreignProduct->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.product_id']);

        $this->assertSame(0, Order::query()->where('restaurant_id', $restaurant->id)->count());
    }

    public function test_public_order_rejects_combo_ids_from_another_restaurant_at_validation_time(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $foreignOwner = User::factory()->create();
        $foreignRestaurant = Restaurant::factory()->create([
            'user_id' => $foreignOwner->id,
            'slug' => 'foreign-combos',
        ]);
        $foreignCategory = Category::create([
            'restaurant_id' => $foreignRestaurant->id,
            'name' => 'Combos',
            'sort_order' => 1,
        ]);
        $foreignProduct = Product::create([
            'category_id' => $foreignCategory->id,
            'name' => 'Base combo',
            'description' => null,
            'price' => 10.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);
        $foreignCombo = Combo::create([
            'restaurant_id' => $foreignRestaurant->id,
            'name' => 'Combo ajeno',
            'description' => null,
            'price' => 18.00,
            'is_available' => true,
        ]);
        $foreignCombo->comboItems()->create([
            'product_id' => $foreignProduct->id,
            'quantity' => 1,
            'sort_order' => 1,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'combo',
                    'combo_id' => $foreignCombo->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.combo_id']);

        $this->assertSame(0, Order::query()->where('restaurant_id', $restaurant->id)->count());
    }

    public function test_public_order_generates_next_numeric_order_number_even_if_latest_row_has_custom_label(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-03 12:00:00', config('app.timezone')));

        try {
            [$user, $restaurant, $category, $table] = $this->restaurantContext();

            $product = Product::create([
                'category_id' => $category->id,
                'name' => 'Tallarin saltado',
                'description' => null,
                'price' => 22.00,
                'is_available' => true,
                'tracks_stock' => false,
                'stock_quantity' => null,
            ]);

            Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'order_number' => '#009',
                'status' => 'cancelled',
                'total' => 22.00,
                'created_at' => now()->subHour(),
                'updated_at' => now()->subHour(),
            ]);

            Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'order_number' => '#CAJA',
                'status' => 'cancelled',
                'total' => 10.00,
                'created_at' => now()->subMinutes(10),
                'updated_at' => now()->subMinutes(10),
            ]);

            $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
                'table_qr' => $table->qr_code,
                'items' => [
                    [
                        'item_type' => 'product',
                        'product_id' => $product->id,
                        'quantity' => 1,
                    ],
                ],
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('order_number', '#010');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_public_order_does_not_expose_internal_exception_messages(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Tallarin verde',
            'description' => 'Especialidad de la casa',
            'price' => 22.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $this->mock(OrderPricingService::class, function ($mock): void {
            $mock->shouldReceive('syncOrderTotals')
                ->once()
                ->andThrow(new \Exception('driver secret failure'));
        });

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'No se pudo procesar el pedido en este momento.');
    }

    public function test_public_order_rejects_a_second_active_order_for_the_same_table(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Seco de res',
            'description' => null,
            'price' => 26.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 0,
            'subtotal_before_discounts' => 0,
            'discount_total' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'La mesa ya tiene una orden activa.');

        $this->assertSame(1, Order::query()->where('table_id', $table->id)->count());
    }

    public function test_public_order_applies_active_automatic_promotion(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lomo saltado',
            'description' => 'Plato fuerte',
            'price' => 30.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Happy hour almuerzo',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_ORDER,
            'discount_type' => OrderDiscount::TYPE_PERCENTAGE,
            'discount_value' => 10.00,
            'minimum_order_subtotal' => 50.00,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $product->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(60.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(6.0, (float) $order->discount_total);
        $this->assertSame(54.0, (float) $order->total);

        $this->assertDatabaseHas('order_discounts', [
            'order_id' => $order->id,
            'name' => 'Happy hour almuerzo',
            'type' => 'percentage',
            'value' => 10.00,
            'amount' => 6.00,
            'is_automatic' => true,
        ]);
    }

    public function test_public_order_applies_product_scoped_automatic_promotion_only_to_selected_product(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $dessert = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $coffee = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe americano',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Promo cheesecake',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $dessert->id,
            'discount_type' => OrderDiscount::TYPE_FIXED,
            'discount_value' => 5.00,
            'minimum_order_subtotal' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $dessert->id,
                    'quantity' => 2,
                ],
                [
                    'item_type' => 'product',
                    'product_id' => $coffee->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(38.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(10.0, (float) $order->discount_total);
        $this->assertSame(28.0, (float) $order->total);

        $this->assertDatabaseHas('order_discounts', [
            'order_id' => $order->id,
            'name' => 'Promo cheesecake',
            'amount' => 10.00,
            'is_automatic' => true,
        ]);
    }

    public function test_public_order_keeps_only_the_best_automatic_promotion_when_multiple_rules_match(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $dessert = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Happy hour general',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_ORDER,
            'discount_type' => OrderDiscount::TYPE_PERCENTAGE,
            'discount_value' => 10.00,
            'minimum_order_subtotal' => 0,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Promo cheesecake',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $dessert->id,
            'discount_type' => OrderDiscount::TYPE_FIXED,
            'discount_value' => 5.00,
            'minimum_order_subtotal' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $dessert->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(30.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(10.0, (float) $order->discount_total);
        $this->assertSame(20.0, (float) $order->total);

        $this->assertDatabaseHas('order_discounts', [
            'order_id' => $order->id,
            'name' => 'Promo cheesecake',
            'amount' => 10.00,
            'is_automatic' => true,
        ]);

        $this->assertDatabaseMissing('order_discounts', [
            'order_id' => $order->id,
            'name' => 'Happy hour general',
        ]);
    }

    public function test_waiter_panel_applies_product_scoped_fixed_discount_for_each_unit(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $dessert = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Promo cheesecake',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $dessert->id,
            'discount_type' => OrderDiscount::TYPE_FIXED,
            'discount_value' => 5.00,
            'minimum_order_subtotal' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->call('addToCart', $dessert->id)
            ->call('updateQuantity', 0, 3)
            ->assertSet('cartSubtotal', 45.0)
            ->assertSet('cartDiscountTotal', 15.0)
            ->assertSet('cartTotal', 30.0)
            ->set('selectedTable', $table->id)
            ->call('createOrder')
            ->assertHasNoErrors();

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(45.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(15.0, (float) $order->discount_total);
        $this->assertSame(30.0, (float) $order->total);
    }

    public function test_public_order_applies_buy_x_pay_y_promotion_for_specific_product(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $dessert = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Cheesecake 3x2',
            'is_active' => true,
            'promotion_mechanic' => OrderPromotion::MECHANIC_BUY_X_PAY_Y,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $dessert->id,
            'discount_type' => OrderDiscount::TYPE_FIXED,
            'discount_value' => 0,
            'trigger_quantity' => 3,
            'charged_quantity' => 2,
            'minimum_order_subtotal' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $dessert->id,
                    'quantity' => 4,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(60.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(15.0, (float) $order->discount_total);
        $this->assertSame(45.0, (float) $order->total);

        $this->assertDatabaseHas('order_discounts', [
            'order_id' => $order->id,
            'name' => 'Cheesecake 3x2',
            'amount' => 15.00,
            'is_automatic' => true,
        ]);
    }

    public function test_combo_lines_do_not_trigger_product_scoped_automatic_promotion(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $dessert = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo postre',
            'description' => null,
            'price' => 15.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->create([
            'product_id' => $dessert->id,
            'quantity' => 1,
            'sort_order' => 1,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Promo cheesecake',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $dessert->id,
            'discount_type' => OrderDiscount::TYPE_FIXED,
            'discount_value' => 5.00,
            'minimum_order_subtotal' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'combo',
                    'combo_id' => $combo->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(30.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(0.0, (float) $order->discount_total);
        $this->assertSame(30.0, (float) $order->total);
        $this->assertDatabaseMissing('order_discounts', [
            'order_id' => $order->id,
            'name' => 'Promo cheesecake',
        ]);
    }

    public function test_combo_lines_do_not_trigger_category_scoped_automatic_promotion(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $drink = Product::create([
            'category_id' => $category->id,
            'name' => 'Limonada',
            'description' => null,
            'price' => 10.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo bebidas',
            'description' => null,
            'price' => 20.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->create([
            'product_id' => $drink->id,
            'quantity' => 2,
            'sort_order' => 1,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => '2x1 bebidas operativas',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_CATEGORY,
            'category_id' => $category->id,
            'discount_type' => OrderDiscount::TYPE_PERCENTAGE,
            'discount_value' => 50.00,
            'minimum_order_subtotal' => 0,
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'combo',
                    'combo_id' => $combo->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(20.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(0.0, (float) $order->discount_total);
        $this->assertSame(20.0, (float) $order->total);
        $this->assertDatabaseMissing('order_discounts', [
            'order_id' => $order->id,
            'name' => '2x1 bebidas operativas',
        ]);
    }

    public function test_waiter_panel_shows_unavailable_and_out_of_stock_products(): void
    {
        [$user, $restaurant, $category] = $this->restaurantContext();

        Product::create([
            'category_id' => $category->id,
            'name' => 'Arroz chaufa',
            'description' => null,
            'price' => 19.00,
            'is_available' => false,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Jugo del día',
            'description' => null,
            'price' => 9.50,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->assertSee('Arroz chaufa')
            ->assertSee('Jugo del día')
            ->assertSee('No disponible')
            ->assertSee('Sin existencias');
    }

    public function test_waiter_panel_decrements_stock_when_creating_order(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Ají de gallina',
            'description' => null,
            'price' => 24.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 4,
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->call('addToCart', $product->id)
            ->call('updateQuantity', 0, 2)
            ->set('selectedTable', $table->id)
            ->call('createOrder')
            ->assertHasNoErrors();

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('orders', [
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
        ]);
    }

    public function test_waiter_panel_rejects_creating_another_active_order_for_the_same_table(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Tallarin saltado',
            'description' => null,
            'price' => 23.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'total' => 0,
            'subtotal_before_discounts' => 0,
            'discount_total' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->call('addToCart', $product->id)
            ->set('selectedTable', $table->id)
            ->call('createOrder')
            ->assertHasErrors(['selectedTable']);

        $this->assertSame(1, Order::query()->where('table_id', $table->id)->count());
    }

    public function test_public_order_can_create_combo_and_decrement_component_stock(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $main = Product::create([
            'category_id' => $category->id,
            'name' => 'Hamburguesa',
            'description' => null,
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 4,
        ]);

        $drink = Product::create([
            'category_id' => $category->id,
            'name' => 'Gaseosa',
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
            'price' => 22.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->createMany([
            ['product_id' => $main->id, 'quantity' => 1, 'sort_order' => 1],
            ['product_id' => $drink->id, 'quantity' => 1, 'sort_order' => 2],
        ]);

        $response = $this->postJson('/m/'.$restaurant->slug.'/order', [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'item_type' => 'combo',
                    'combo_id' => $combo->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'combo_id' => $combo->id,
            'quantity' => 2,
        ]);
        $this->assertSame(2, $main->fresh()->stock_quantity);
        $this->assertSame(3, $drink->fresh()->stock_quantity);
        $this->assertSame(44.0, (float) $order->total);
    }

    public function test_waiter_panel_can_add_combo_to_cart_and_persist_it(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $main = Product::create([
            'category_id' => $category->id,
            'name' => 'Pollo broaster',
            'description' => null,
            'price' => 17.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 6,
        ]);

        $side = Product::create([
            'category_id' => $category->id,
            'name' => 'Papas fritas',
            'description' => null,
            'price' => 7.00,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 6,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo broaster',
            'description' => null,
            'price' => 21.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->createMany([
            ['product_id' => $main->id, 'quantity' => 1, 'sort_order' => 1],
            ['product_id' => $side->id, 'quantity' => 1, 'sort_order' => 2],
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->call('addComboToCart', $combo->id)
            ->call('updateQuantity', 0, 2)
            ->assertSet('cartSubtotal', 42.0)
            ->set('selectedTable', $table->id)
            ->call('createOrder')
            ->assertHasNoErrors();

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'combo_id' => $combo->id,
            'quantity' => 2,
        ]);
        $this->assertSame(4, $main->fresh()->stock_quantity);
        $this->assertSame(4, $side->fresh()->stock_quantity);
    }

    public function test_waiter_panel_persists_manual_discount_on_order(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Ají de gallina',
            'description' => null,
            'price' => 24.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->call('addToCart', $product->id)
            ->call('updateQuantity', 0, 2)
            ->set('selectedTable', $table->id)
            ->set('hasManualDiscount', true)
            ->set('manualDiscountName', 'Cliente frecuente')
            ->set('manualDiscountType', 'percentage')
            ->set('manualDiscountValue', '10')
            ->set('manualDiscountReason', 'Beneficio por recompra')
            ->call('createOrder')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('orders', [
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'subtotal_before_discounts' => 48.00,
            'discount_total' => 4.80,
            'total' => 43.20,
        ]);

        $this->assertDatabaseHas('order_discounts', [
            'name' => 'Cliente frecuente',
            'type' => 'percentage',
            'value' => 10.00,
            'amount' => 4.80,
            'reason' => 'Beneficio por recompra',
            'applied_by_user_id' => $user->id,
        ]);
    }

    public function test_waiter_panel_applies_category_scoped_automatic_promotion_to_eligible_subtotal_only(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        $drinks = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 2,
        ]);

        $mainDish = Product::create([
            'category_id' => $category->id,
            'name' => 'Ají de gallina',
            'description' => null,
            'price' => 24.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $drink = Product::create([
            'category_id' => $drinks->id,
            'name' => 'Limonada',
            'description' => null,
            'price' => 10.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        OrderPromotion::create([
            'restaurant_id' => $restaurant->id,
            'name' => '2x1 bebidas operativas',
            'is_active' => true,
            'scope_type' => OrderPromotion::SCOPE_CATEGORY,
            'category_id' => $drinks->id,
            'discount_type' => OrderDiscount::TYPE_PERCENTAGE,
            'discount_value' => 50.00,
            'minimum_order_subtotal' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->call('addToCart', $mainDish->id)
            ->call('addToCart', $drink->id)
            ->call('updateQuantity', 0, 2)
            ->call('updateQuantity', 1, 2)
            ->set('selectedTable', $table->id)
            ->call('createOrder')
            ->assertHasNoErrors();

        $order = Order::query()->latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame(68.0, (float) $order->subtotal_before_discounts);
        $this->assertSame(10.0, (float) $order->discount_total);
        $this->assertSame(58.0, (float) $order->total);

        $this->assertDatabaseHas('order_discounts', [
            'order_id' => $order->id,
            'name' => '2x1 bebidas operativas',
            'amount' => 10.00,
            'is_automatic' => true,
        ]);
    }

    public function test_waiter_panel_refreshes_table_status_when_tables_are_reloaded(): void
    {
        [$user, $restaurant, $category, $table] = $this->restaurantContext();

        Livewire::actingAs($user)
            ->test(WaiterPanel::class)
            ->set('selectedTable', $table->id)
            ->tap(function () use ($table) {
                $table->update(['status' => 'reserved']);
            })
            ->call('refreshTables')
            ->assertSee('Reservada')
            ->assertSee('Mesa reservada');
    }

    public function test_waiter_panel_clears_stale_cart_and_reloads_catalog_after_switching_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'waiter-a']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'waiter-b']);

        $categoryA = Category::create([
            'restaurant_id' => $restaurantA->id,
            'name' => 'Fondos A',
            'sort_order' => 1,
        ]);
        $categoryB = Category::create([
            'restaurant_id' => $restaurantB->id,
            'name' => 'Fondos B',
            'sort_order' => 1,
        ]);

        $productA = Product::create([
            'category_id' => $categoryA->id,
            'name' => 'Ají A',
            'description' => null,
            'price' => 20,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);
        $productB = Product::create([
            'category_id' => $categoryB->id,
            'name' => 'Ají B',
            'description' => null,
            'price' => 22,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $tableA = Table::create([
            'restaurant_id' => $restaurantA->id,
            'number' => '1',
            'status' => 'available',
            'capacity' => 4,
        ]);
        Table::create([
            'restaurant_id' => $restaurantB->id,
            'number' => '2',
            'status' => 'available',
            'capacity' => 4,
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(WaiterPanel::class)
            ->call('addToCart', $productA->id)
            ->set('selectedTable', $tableA->id);

        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        $instance->refreshTables();

        $this->assertSame([], $instance->cart);
        $this->assertNull($instance->selectedTable);
        $this->assertSame(['Ají B'], $instance->products->pluck('name')->all());
        $this->assertSame(['2'], $instance->tables->pluck('number')->all());
    }

    /**
     * @return array{0: User, 1: Restaurant, 2: Category, 3: Table}
     */
    private function restaurantContext(): array
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'inventario-demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Fondos',
            'sort_order' => 1,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'status' => 'available',
            'capacity' => 4,
        ]);

        return [$user, $restaurant, $category, $table];
    }
}