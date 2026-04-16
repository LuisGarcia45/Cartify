<?php

namespace Tests\Feature;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderActionLog;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * Pruebas de fallos en el proceso de cobro de pedidos.
 *
 * Cubre: estado incorrecto del pedido, método de pago inválido,
 * autorización de restaurante, idempotencia y auditoría.
 */
class PaymentFailureTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * Prepara un contexto de cobro estándar.
     * Devuelve [$user, $restaurant, $table, $order] con la orden en 'delivered'.
     */
    private function makeContext(string $orderStatus = 'delivered', ?User $user = null): array
    {
        $user ??= User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'payment-fail-' . uniqid(),
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Café',
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '3',
            'status' => Table::STATUS_OCCUPIED,
            'capacity' => 2,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => $orderStatus,
            'subtotal_before_discounts' => 16.00,
            'discount_total' => 0.00,
            'total' => 16.00,
            'confirmed_at' => in_array($orderStatus, ['confirmed', 'preparing', 'ready', 'delivered', 'paid'])
                ? now()
                : null,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 8.00,
            'subtotal' => 16.00,
        ]);

        return [$user, $restaurant, $table, $order];
    }

    // -----------------------------------------------------------------------
    // Estado incorrecto del pedido
    // -----------------------------------------------------------------------

    /** @test */
    public function payment_fails_when_order_is_pending(): void
    {
        [$user, , , $order] = $this->makeContext('pending');

        $response = $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash']);

        $response->assertRedirect(route('payments.index'));
        $response->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    /** @test */
    public function payment_fails_when_order_is_confirmed(): void
    {
        [$user, , , $order] = $this->makeContext('confirmed');

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    /** @test */
    public function payment_fails_when_order_is_cancelled(): void
    {
        [$user, , , $order] = $this->makeContext('cancelled');

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('error');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    // -----------------------------------------------------------------------
    // Método de pago inválido
    // -----------------------------------------------------------------------

    /** @test */
    public function payment_fails_with_invalid_payment_method(): void
    {
        [$user, , , $order] = $this->makeContext('delivered');

        $response = $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'bitcoin']);

        $response->assertSessionHasErrors('payment_method');
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    /** @test */
    public function payment_fails_when_payment_method_is_missing(): void
    {
        [$user, , , $order] = $this->makeContext('delivered');

        $response = $this->actingAs($user)
            ->patch(route('payments.collect', $order), []);

        $response->assertSessionHasErrors('payment_method');
        $this->assertSame('delivered', $order->fresh()->status);
    }

    // -----------------------------------------------------------------------
    // Autorización de restaurante
    // -----------------------------------------------------------------------

    /** @test */
    public function payment_fails_when_order_belongs_to_different_restaurant(): void
    {
        // Segundo usuario con su propio restaurante y pedido
        $otherUser = User::factory()->basic()->create();
        $otherRestaurant = Restaurant::factory()->create([
            'user_id' => $otherUser->id,
            'slug' => 'other-rest-' . uniqid(),
        ]);
        $otherTable = Table::create([
            'restaurant_id' => $otherRestaurant->id,
            'number' => '99',
            'status' => Table::STATUS_OCCUPIED,
            'capacity' => 4,
        ]);
        $foreignOrder = Order::create([
            'restaurant_id' => $otherRestaurant->id,
            'table_id' => $otherTable->id,
            'status' => 'delivered',
            'subtotal_before_discounts' => 20.00,
            'discount_total' => 0.00,
            'total' => 20.00,
            'confirmed_at' => now(),
        ]);

        // Usuario A intenta cobrar el pedido de usuario B
        [$userA] = $this->makeContext('delivered');

        $this->actingAs($userA)
            ->patch(route('payments.collect', $foreignOrder), ['payment_method' => 'cash'])
            ->assertStatus(403);

        $this->assertSame('delivered', $foreignOrder->fresh()->status);
    }

    // -----------------------------------------------------------------------
    // Idempotencia: pedido ya pagado
    // -----------------------------------------------------------------------

    /** @test */
    public function payment_on_already_paid_order_redirects_with_success_message(): void
    {
        [$user, , , $order] = $this->makeContext('delivered');

        // Primer cobro exitoso
        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash'])
            ->assertRedirect(route('payments.index'));

        $this->assertSame('paid', $order->fresh()->status);

        // Segundo intento sobre el pedido ya pagado → debe redirigir con success (idempotente)
        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'card'])
            ->assertRedirect(route('payments.index'))
            ->assertSessionHas('success');

        // El método de pago original no debe haberse sobreescrito
        $this->assertSame('cash', $order->fresh()->payment_method);
    }

    // -----------------------------------------------------------------------
    // Auditoría
    // -----------------------------------------------------------------------

    /** @test */
    public function action_log_is_not_created_when_payment_fails(): void
    {
        [$user, , , $order] = $this->makeContext('pending');

        $logsBefore = OrderActionLog::where('order_id', $order->id)
            ->where('action', OrderActionLog::ACTION_PAYMENT_COLLECTED)
            ->count();

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash']);

        $logsAfter = OrderActionLog::where('order_id', $order->id)
            ->where('action', OrderActionLog::ACTION_PAYMENT_COLLECTED)
            ->count();

        $this->assertSame($logsBefore, $logsAfter, 'No debe generarse log de cobro cuando falla el pago.');
    }

    /** @test */
    public function action_log_is_created_on_successful_payment(): void
    {
        [$user, , , $order] = $this->makeContext('delivered');

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'yape'])
            ->assertRedirect(route('payments.index'));

        $log = OrderActionLog::where('order_id', $order->id)
            ->where('action', OrderActionLog::ACTION_PAYMENT_COLLECTED)
            ->first();

        $this->assertNotNull($log, 'Debe existir un log de cobro exitoso.');
        $this->assertSame('yape', data_get($log->meta, 'payment_method'));
    }

    // -----------------------------------------------------------------------
    // Evento de tiempo real
    // -----------------------------------------------------------------------

    /** @test */
    public function payment_failure_does_not_dispatch_realtime_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        [$user, , , $order] = $this->makeContext('pending');

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash']);

        Event::assertNotDispatched(RestaurantOrdersUpdated::class);
    }

    /** @test */
    public function successful_payment_dispatches_realtime_event(): void
    {
        Event::fake([RestaurantOrdersUpdated::class]);

        [$user, $restaurant, , $order] = $this->makeContext('delivered');

        $this->actingAs($user)
            ->patch(route('payments.collect', $order), ['payment_method' => 'cash']);

        Event::assertDispatched(RestaurantOrdersUpdated::class, function ($event) use ($restaurant, $order) {
            return $event->restaurantId === $restaurant->id
                && $event->orderId === $order->id;
        });
    }
}
