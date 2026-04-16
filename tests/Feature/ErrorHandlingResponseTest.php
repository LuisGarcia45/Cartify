<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pruebas de manejo y formato de errores en las respuestas HTTP.
 *
 * Cubre: que los errores de servidor devuelvan JSON genérico en
 * peticiones AJAX, que los mensajes sean amigables y no expongan
 * datos sensibles, y que los errores queden registrados en los logs.
 */
class ErrorHandlingResponseTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function makeContext(?User $owner = null): array
    {
        $owner ??= User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'err-test-' . uniqid(),
        ]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Cat',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Producto',
            'price' => 10.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        return compact('owner', 'restaurant', 'category', 'product', 'table');
    }

    // -----------------------------------------------------------------------
    // Errores 5xx: el handler devuelve JSON genérico en peticiones AJAX
    // -----------------------------------------------------------------------

    /** @test */
    public function server_error_in_ajax_request_returns_generic_json_message(): void
    {
        // Registramos una ruta temporal que fuerza un error de servidor
        Route::get('/_test/force-500', function () {
            throw new \RuntimeException('Error interno de prueba con datos sensibles: DB_PASSWORD=secret123');
        })->middleware('web');

        $response = $this->getJson('/_test/force-500');

        $response->assertStatus(500);

        // El mensaje debe ser genérico, sin revelar el mensaje original
        $body = $response->json();
        $this->assertArrayHasKey('message', $body);
        $this->assertStringNotContainsStringIgnoringCase('secret123', $body['message']);
        $this->assertStringNotContainsStringIgnoringCase('DB_PASSWORD', $body['message']);
        $this->assertStringNotContainsStringIgnoringCase('RuntimeException', $body['message']);
    }

    /** @test */
    public function server_error_in_ajax_request_does_not_expose_stack_trace(): void
    {
        Route::get('/_test/force-500-trace', function () {
            throw new \Exception('Fallo de prueba');
        })->middleware('web');

        $response = $this->getJson('/_test/force-500-trace');

        $response->assertStatus(500);

        $body = $response->json();
        $this->assertArrayNotHasKey('exception', $body);
        $this->assertArrayNotHasKey('trace', $body);
        $this->assertArrayNotHasKey('file', $body);
        $this->assertArrayNotHasKey('line', $body);
    }

    // -----------------------------------------------------------------------
    // Errores de validación: mensaje específico, no genérico
    // -----------------------------------------------------------------------

    /** @test */
    public function validation_error_returns_422_with_field_level_messages(): void
    {
        $ctx = $this->makeContext();

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [], // Array vacío → fallo de validación
            ]
        );

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'errors']);
        $this->assertArrayHasKey('items', $response->json('errors'));
    }

    /** @test */
    public function validation_error_on_payment_returns_422_with_method_error(): void
    {
        $user = User::factory()->basic()->create();
        $ctx = $this->makeContext($user);
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'delivered',
            'subtotal_before_discounts' => 10.00,
            'discount_total' => 0.00,
            'total' => 10.00,
            'confirmed_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->patchJson(route('payments.collect', $order), [
                'payment_method' => 'cripto', // Método inválido
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['payment_method']);
    }

    // -----------------------------------------------------------------------
    // Errores de dominio: mensaje amigable, sin datos técnicos
    // -----------------------------------------------------------------------

    /** @test */
    public function domain_error_on_order_creation_returns_friendly_message(): void
    {
        $ctx = $this->makeContext();

        // Crear pedido activo para forzar DomainException
        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $response = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [
                    ['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1],
                ],
            ]
        );

        $response->assertStatus(422);
        $body = $response->json();

        $this->assertArrayHasKey('message', $body);
        $this->assertIsString($body['message']);
        $this->assertGreaterThan(5, strlen($body['message']), 'El mensaje debe ser descriptivo.');

        // No debe contener información técnica interna
        $this->assertStringNotContainsStringIgnoringCase('DomainException', $body['message']);
        $this->assertStringNotContainsStringIgnoringCase('Exception', $body['message']);
        $this->assertStringNotContainsStringIgnoringCase('::class', $body['message']);
    }

    /** @test */
    public function domain_error_on_payment_returns_friendly_message_in_session(): void
    {
        $user = User::factory()->basic()->create();
        $ctx = $this->makeContext($user);
        $order = Order::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
            'status' => 'pending', // No está en delivered → DomainException
            'subtotal_before_discounts' => 10.00,
            'discount_total' => 0.00,
            'total' => 10.00,
        ]);

        $response = $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash']);

        $response->assertRedirect(route('payments.index'));
        $response->assertSessionHas('error');

        $errorMessage = session('error');
        $this->assertIsString($errorMessage);
        $this->assertStringNotContainsStringIgnoringCase('DomainException', $errorMessage);
    }

    // -----------------------------------------------------------------------
    // Errores de autorización: respuestas consistentes
    // -----------------------------------------------------------------------

    /** @test */
    public function unauthenticated_request_to_protected_route_redirects_to_login(): void
    {
        $response = $this->get(route('payments.index'));

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function payment_on_foreign_restaurant_order_returns_403(): void
    {
        // User A owns restaurant A
        $ownerA = User::factory()->basic()->create();
        Restaurant::factory()->create([
            'user_id' => $ownerA->id,
            'slug' => 'owner-a-' . uniqid(),
        ]);

        // User B owns restaurant B with a delivered order
        $ownerB = User::factory()->basic()->create();
        $restaurantB = Restaurant::factory()->create([
            'user_id' => $ownerB->id,
            'slug' => 'owner-b-' . uniqid(),
        ]);
        $tableB = Table::create([
            'restaurant_id' => $restaurantB->id,
            'number' => '99',
            'status' => Table::STATUS_OCCUPIED,
            'capacity' => 4,
        ]);
        $foreignOrder = Order::create([
            'restaurant_id' => $restaurantB->id,
            'table_id' => $tableB->id,
            'status' => 'delivered',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
            'confirmed_at' => now(),
        ]);

        // User A tries to collect payment on User B's order → 403
        $this->actingAs($ownerA)
            ->patch(route('payments.collect', $foreignOrder), ['payment_method' => 'cash'])
            ->assertStatus(403);
    }

    // -----------------------------------------------------------------------
    // Registro en logs
    // -----------------------------------------------------------------------

    /** @test */
    public function unhandled_exception_is_reported_to_log(): void
    {
        Log::spy();

        Route::get('/_test/force-log-error', function () {
            throw new \RuntimeException('Error que debe ir al log');
        })->middleware('web');

        $this->getJson('/_test/force-log-error');

        // Laravel registra excepciones no manejadas con nivel 'error' por defecto.
        Log::shouldHaveReceived('error')->once();
    }

    // -----------------------------------------------------------------------
    // Consistencia del formato de error en la API
    // -----------------------------------------------------------------------

    /** @test */
    public function all_order_creation_errors_return_success_false_field(): void
    {
        $ctx = $this->makeContext();

        // 1. Mesa ocupada
        Order::factory()->pending()->create([
            'restaurant_id' => $ctx['restaurant']->id,
            'table_id' => $ctx['table']->id,
        ]);
        $ctx['table']->update(['status' => Table::STATUS_OCCUPIED]);

        $response1 = $this->postJson(
            route('order.store', $ctx['restaurant']),
            [
                'table_qr' => $ctx['table']->qr_code,
                'items' => [['item_type' => 'product', 'product_id' => $ctx['product']->id, 'quantity' => 1]],
            ]
        );

        $this->assertFalse((bool) $response1->json('success'));

        // 2. Restaurante sin feature
        $basicOwner = User::factory()->basic()->create();
        $basicRestaurant = Restaurant::factory()->create([
            'user_id' => $basicOwner->id,
            'slug' => 'basic-' . uniqid(),
        ]);
        $basicCat = Category::create(['restaurant_id' => $basicRestaurant->id, 'name' => 'Cat', 'sort_order' => 1]);
        $basicProduct = Product::create([
            'restaurant_id' => $basicRestaurant->id,
            'category_id' => $basicCat->id,
            'name' => 'P',
            'price' => 5.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);
        $basicTable = Table::factory()->available()->create(['restaurant_id' => $basicRestaurant->id]);

        $response2 = $this->postJson(
            route('order.store', $basicRestaurant),
            [
                'table_qr' => $basicTable->qr_code,
                'items' => [['item_type' => 'product', 'product_id' => $basicProduct->id, 'quantity' => 1]],
            ]
        );

        $this->assertFalse((bool) $response2->json('success'));
    }
}
