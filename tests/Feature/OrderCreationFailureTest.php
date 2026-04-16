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
 * Pruebas de fallos en la creación de pedidos desde el menú público.
 *
 * Cubre: validación de datos, conflictos de mesa, stock insuficiente,
 * acceso por plan y rollback de base de datos en caso de error.
 */
class OrderCreationFailureTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * Crea la estructura mínima para hacer un pedido:
     * restaurante con owner professional (tiene FEATURE_SELF_ORDERING),
     * una categoría, un producto disponible y una mesa libre.
     */
    private function makeContext(array $productOverrides = []): array
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'test-restaurant-' . uniqid(),
        ]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Platos',
            'sort_order' => 1,
        ]);
        $product = Product::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Lomo saltado',
            'price' => 28.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ], $productOverrides));
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        return compact('owner', 'restaurant', 'category', 'product', 'table');
    }

    private function validPayload(array $context, array $overrides = []): array
    {
        return array_merge([
            'table_qr' => $context['table']->qr_code,
            'items' => [
                [
                    'item_type' => 'product',
                    'product_id' => $context['product']->id,
                    'quantity' => 1,
                ],
            ],
        ], $overrides);
    }

    // -----------------------------------------------------------------------
    // Validación de datos
    // -----------------------------------------------------------------------

    /** @test */
    public function order_fails_when_items_array_is_empty(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            ['table_qr' => $ctx['table']->qr_code, 'items' => []]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items']);
    }

    /** @test */
    public function order_fails_when_item_type_is_missing(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [['product_id' => $ctx['product']->id, 'quantity' => 1]],
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.item_type']);
    }

    /** @test */
    public function order_fails_when_quantity_is_zero(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 0],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.quantity']);
    }

    /** @test */
    public function order_fails_when_quantity_exceeds_maximum(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 100],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.quantity']);
    }

    /** @test */
    public function order_fails_when_table_qr_is_missing(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['table_qr']);
    }

    /** @test */
    public function order_fails_when_product_does_not_belong_to_restaurant(): void
    {
        $ctx = $this->makeContext();

        // Producto de otro restaurante
        $otherOwner = User::factory()->professional()->create();
        $otherRestaurant = Restaurant::factory()->create(['user_id' => $otherOwner->id, 'slug' => 'other-' . uniqid()]);
        $otherCategory = Category::create(['restaurant_id' => $otherRestaurant->id, 'name' => 'Otros', 'sort_order' => 1]);
        $foreignProduct = Product::create([
            'restaurant_id' => $otherRestaurant->id,
            'category_id' => $otherCategory->id,
            'name' => 'Producto ajeno',
            'price' => 10.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $foreignProduct->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
    }

    // -----------------------------------------------------------------------
    // Conflictos de mesa
    // -----------------------------------------------------------------------

    /** @test */
    public function order_fails_when_table_already_has_an_active_order(): void
    {
        $ctx = $this->makeContext();

        // Crear un pedido activo en la mesa
        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            $this->validPayload($ctx)
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        // El mensaje debe ser amigable, no un stack trace
        $this->assertArrayHasKey('message', $response->json());
        $this->assertNotEmpty($response->json('message'));
    }

    /** @test */
    public function order_fails_when_table_qr_code_does_not_exist(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => 'qr-inexistente-' . uniqid(),
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        // ModelNotFoundException → 404
        $response->assertStatus(404);
    }

    // -----------------------------------------------------------------------
    // Stock e inventario
    // -----------------------------------------------------------------------

    /** @test */
    public function order_fails_when_product_is_not_available(): void
    {
        $ctx = $this->makeContext(['is_available' => false]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            $this->validPayload($ctx)
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertNotEmpty($response->json('message'));
    }

    /** @test */
    public function order_fails_when_tracked_stock_is_insufficient(): void
    {
        $ctx = $this->makeContext([
            'tracks_stock' => true,
            'stock_quantity' => 1,
        ]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    [
                        'item_type' => 'product',
                        'product_id' => $ctx['product']->id,
                        'quantity' => 5, // Pide 5 pero solo hay 1
                    ],
                ],
            ]
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertNotEmpty($response->json('message'));
    }

    /** @test */
    public function stock_is_decremented_after_successful_order(): void
    {
        $ctx = $this->makeContext([
            'tracks_stock' => true,
            'stock_quantity' => 10,
        ]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    [
                        'item_type' => 'product',
                        'product_id' => $ctx['product']->id,
                        'quantity' => 3,
                    ],
                ],
            ]
        );

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertSame(7, (int) $ctx['product']->fresh()->stock_quantity);
    }

    // -----------------------------------------------------------------------
    // Control de acceso por plan
    // -----------------------------------------------------------------------

    /** @test */
    public function order_fails_when_restaurant_owner_lacks_self_ordering_feature(): void
    {
        // Usuario 'basic' no tiene FEATURE_SELF_ORDERING (requiere professional)
        $owner = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'basic-restaurant-' . uniqid(),
        ]);
        $category = Category::create(['restaurant_id' => $restaurant->id, 'name' => 'Cat', 'sort_order' => 1]);
        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Producto',
            'price' => 10.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        $response = $this->postJson(
            route('order.store', $restaurant),
            [
                'table_qr' => $table->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $product->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(403);
        $response->assertJson(['success' => false]);
    }

    // -----------------------------------------------------------------------
    // Integridad de la base de datos en fallos
    // -----------------------------------------------------------------------

    /** @test */
    public function no_order_is_persisted_when_creation_fails_due_to_table_conflict(): void
    {
        $ctx = $this->makeContext();

        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $ordersBefore = Order::where('restaurant_id', $ctx['restaurant']->id)->count();

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            $this->validPayload($ctx)
        );

        $ordersAfter = Order::where('restaurant_id', $ctx['restaurant']->id)->count();
        $this->assertSame($ordersBefore, $ordersAfter, 'No debe quedar ningún pedido parcial en la base de datos.');
    }

    /** @test */
    public function no_order_is_persisted_when_creation_fails_due_to_stock(): void
    {
        $ctx = $this->makeContext(['tracks_stock' => true, 'stock_quantity' => 0, 'is_available' => false]);

        $ordersBefore = Order::where('restaurant_id', $ctx['restaurant']->id)->count();

        $this->postJson(
            route('order.store', $ctx['restaurant']),
            $this->validPayload($ctx)
        );

        $ordersAfter = Order::where('restaurant_id', $ctx['restaurant']->id)->count();
        $this->assertSame($ordersBefore, $ordersAfter, 'El rollback debe evitar pedidos huérfanos.');
    }

    // -----------------------------------------------------------------------
    // Formato de mensajes de error
    // -----------------------------------------------------------------------

    /** @test */
    public function error_response_does_not_expose_stack_trace_or_sensitive_data(): void
    {
        $ctx = $this->makeContext();

        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            $this->validPayload($ctx)
        );

        $body = $response->json();

        $this->assertArrayNotHasKey('exception', $body, 'No debe exponerse el tipo de excepción.');
        $this->assertArrayNotHasKey('trace', $body, 'No debe exponerse el stack trace.');
        $this->assertArrayNotHasKey('file', $body, 'No debe exponerse la ruta del archivo de error.');
    }

    /** @test */
    public function successful_order_returns_order_number_and_total(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            $this->validPayload($ctx)
        );

        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'message', 'order_number', 'total']);
        $response->assertJson(['success' => true]);
        $this->assertNotEmpty($response->json('order_number'));
    }
}
