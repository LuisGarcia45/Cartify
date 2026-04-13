<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_plan_hides_locked_sections_in_navigation(): void
    {
        $user = User::factory()->core()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'core-demo']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee(route('menu.index'), false);
        $response->assertSee(route('restaurant.edit'), false);
        $response->assertDontSee(route('tables.index'), false);
        $response->assertDontSee(route('waiter.panel'), false);
        $response->assertDontSee(route('orders.index'), false);
        $response->assertDontSee(route('payments.index'), false);
        $response->assertDontSee(route('reports.index'), false);
        $response->assertDontSee(route('restaurants.manage'), false);
    }

    public function test_basic_plan_can_access_operational_sections_but_not_advanced_or_multi_branch(): void
    {
        $user = User::factory()->basic()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'basic-demo']);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('tables.index'), false);
        $dashboard->assertSee(route('waiter.panel'), false);
        $dashboard->assertSee(route('orders.index'), false);
        $dashboard->assertSee(route('payments.index'), false);
        $dashboard->assertDontSee(route('reports.index'), false);
        $dashboard->assertDontSee(route('restaurants.manage'), false);

        $this->actingAs($user)->get(route('tables.index'))->assertOk();
        $this->actingAs($user)->get(route('orders.index'))->assertOk();
        $this->actingAs($user)->get(route('payments.index'))->assertOk();
        $this->actingAs($user)->get(route('waiter.panel'))->assertOk();
        $this->actingAs($user)->get(route('reports.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($user)->get(route('restaurants.manage'))->assertRedirect(route('dashboard'));
    }

    public function test_basic_plan_is_limited_to_ten_tables(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);

        foreach (range(1, 10) as $number) {
            Table::create([
                'restaurant_id' => $restaurant->id,
                'number' => (string) $number,
                'capacity' => 4,
                'status' => 'available',
            ]);
        }

        $response = $this->actingAs($user)->post(route('tables.store'), [
            'number' => '11',
            'capacity' => 4,
        ]);

        $response->assertSessionHasErrors('number');
        $this->assertDatabaseMissing('tables', [
            'restaurant_id' => $restaurant->id,
            'number' => '11',
        ]);
    }

    public function test_professional_plan_can_access_reports_and_qr_features(): void
    {
        $user = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'capacity' => 4,
            'status' => 'available',
        ]);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('reports.index'), false);
        $this->actingAs($user)->get(route('tables.qr', $table))->assertOk();
    }

    public function test_complete_plan_can_access_multi_restaurant_section(): void
    {
        $user = User::factory()->complete()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'complete-demo']);

        $dashboard = $this->actingAs($user)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('restaurants.manage'), false);

        $this->actingAs($user)->get(route('restaurants.manage'))->assertOk();
    }

    public function test_public_order_requires_professional_plan_or_higher(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'basic-qr-demo']);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Entradas',
            'sort_order' => 1,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Empanada',
            'description' => 'Horneada',
            'price' => 10,
            'image_path' => null,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => 0,
        ]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'capacity' => 4,
            'status' => 'available',
        ]);

        $response = $this->postJson(route('order.store', $restaurant), [
            'table_qr' => $table->qr_code,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response
            ->assertForbidden()
            ->assertJsonPath('message', 'Este restaurante no tiene habilitados los pedidos autonomos.');
    }

    public function test_public_menu_qr_does_not_expose_table_ordering_ui_without_professional_features(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'basic-menu-demo']);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Entradas',
            'sort_order' => 1,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Empanada',
            'description' => 'Horneada',
            'price' => 10,
            'image_path' => null,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => 0,
        ]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'capacity' => 4,
            'status' => 'available',
        ]);

        $response = $this->get(route('menu.table', ['restaurant' => $restaurant, 'qr' => $table->qr_code]));

        $response->assertOk();
        $response->assertSee('Carta digital');
        $response->assertDontSee('Pedido desde 1');
        $response->assertDontSee(route('order.store', $restaurant), false);
    }

    public function test_public_menu_qr_exposes_table_ordering_ui_for_professional_plan(): void
    {
        $user = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'pro-menu-demo']);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Entradas',
            'sort_order' => 1,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Empanada',
            'description' => 'Horneada',
            'price' => 10,
            'image_path' => null,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => 0,
        ]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'capacity' => 4,
            'status' => 'available',
        ]);

        $response = $this->get(route('menu.table', ['restaurant' => $restaurant, 'qr' => $table->qr_code]));

        $response->assertOk();
        $response->assertSee('Pedido desde 1');
        $response->assertSee(route('order.store', $restaurant), false);
    }

    public function test_basic_user_without_restaurant_is_redirected_back_to_dashboard_from_restaurant_routes(): void
    {
        $user = User::factory()->basic()->create();

        $response = $this->actingAs($user)->get(route('restaurant.edit'));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error', 'No hay un restaurante asociado a tu cuenta.');
    }
}