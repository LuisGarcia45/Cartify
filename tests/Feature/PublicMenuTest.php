<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Combo;
use App\Models\Order;
use App\Models\Product;
use App\Models\PublicMenuPromotion;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_public_menu_by_slug(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Café Central',
            'slug' => 'cafe-central',
            'public_menu_header_background' => '#112233',
            'public_menu_main_background' => '#f5e6c8',
            'public_menu_hero_kicker' => 'Favoritos del café',
            'public_menu_hero_title' => 'Encuentra algo recién hecho para esta mesa.',
            'public_menu_hero_body' => 'Recorre categorías, descubre postres y suma bebidas o extras sin perder tiempo.',
            'public_menu_hero_gradient_from' => '#111827',
            'public_menu_hero_gradient_via' => '#0f766e',
            'public_menu_hero_gradient_to' => '#2563eb',
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'display_mode' => 'inline',
            'layout_variant' => 'spotlight',
            'image_path' => 'restaurants/promotions/solo-imagen-1.jpg',
            'image_frame' => 'square',
            'image_only' => true,
            'sort_order' => 1,
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'badge' => 'Últimas mesas',
            'title' => 'Cena maridaje del viernes',
            'body' => 'Reserva anticipada con menú especial y copa de cortesía.',
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addDays(2)->toDateString(),
            'theme' => 'sunset',
            'layout_variant' => 'banner',
            'display_mode' => 'strip',
            'image_path' => 'restaurants/promotions/banner-principal.jpg',
            'image_as_background' => true,
            'sort_order' => 2,
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres',
            'sort_order' => 1,
            'icon' => 'mdi:cake-variant',
            'accent_color' => '#be185d',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Café solo',
            'description' => 'Intenso',
            'price' => 1.5,
            'is_available' => true,
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'badge' => 'Solo bebidas',
            'title' => 'Refill especial',
            'body' => 'Recarga con precio promocional en esta categoría.',
            'display_mode' => 'category',
            'layout_variant' => 'split',
            'sort_order' => 3,
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'badge' => 'Popup de bienvenida',
            'title' => 'Cupón por primera visita',
            'body' => 'Muestra este mensaje en caja para activar el descuento.',
            'display_mode' => 'popup',
            'layout_variant' => 'spotlight',
            'sort_order' => 4,
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'display_mode' => 'inline',
            'layout_variant' => 'spotlight',
            'image_path' => 'restaurants/promotions/solo-imagen-2.jpg',
            'image_frame' => 'square',
            'image_only' => true,
            'sort_order' => 5,
        ]);

        $response = $this->get('/m/cafe-central');

        $response->assertOk();
        $response->assertSee('Café Central', false);
        $response->assertSee('Café solo', false);
        $response->assertSee('Cena maridaje del viernes', false);
        $response->assertSee('background-image: linear-gradient', false);
        $response->assertSee('#112233', false);
        $response->assertSee('#f5e6c8', false);
        $response->assertSee('Favoritos del café', false);
        $response->assertSee('Encuentra algo recién hecho para esta mesa.', false);
        $response->assertSee('Recorre categorías, descubre postres y suma bebidas o extras sin perder tiempo.', false);
        $response->assertSee('linear-gradient(135deg, #111827 0%, #0f766e 54%, #2563eb 100%)', false);
        $response->assertSee('data-promotion-carousel', false);
        $response->assertSee('data-carousel-layout="square-pair"', false);
        $response->assertSee('data-promotion-style="image-only"', false);
        $response->assertSee('data-promotion-shape="square"', false);
        $response->assertSee('w-[calc(50%-0.5rem)]', false);
        $response->assertSee('Refill especial', false);
        $response->assertSee('mdi:cake-variant', false);
        $response->assertSee('--category-accent:190, 24, 93;', false);
        $response->assertSee('Cupón por primera visita', false);
    }

    public function test_expired_public_promotion_is_not_rendered(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Café Central',
            'slug' => 'cafe-central',
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'badge' => 'Promo especial',
            'title' => 'Desayuno extendido',
            'body' => 'Solo por esta semana.',
            'starts_at' => now()->subDays(10)->toDateString(),
            'ends_at' => now()->subDay()->toDateString(),
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Café solo',
            'description' => 'Intenso',
            'price' => 1.5,
            'is_available' => true,
        ]);

        $response = $this->get('/m/cafe-central');

        $response->assertOk();
        $response->assertDontSee('Desayuno extendido', false);
    }

    public function test_public_menu_ignores_active_promotions_without_renderable_content(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-empty',
        ]);

        PublicMenuPromotion::factory()->create([
            'restaurant_id' => $restaurant->id,
            'display_mode' => 'inline',
            'badge' => null,
            'title' => null,
            'body' => null,
            'image_path' => null,
            'cta_label' => null,
            'cta_url' => null,
            'is_active' => true,
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Infusión',
            'description' => 'Caliente',
            'price' => 7.5,
            'is_available' => true,
        ]);

        $response = $this->get('/m/promo-empty');

        $response->assertOk();
        $response->assertDontSee('Promociones destacadas', false);
        $response->assertDontSee('Beneficio visible para activar la compra', false);
        $response->assertDontSee('Momento ideal para aprovechar esta promo', false);
    }

    public function test_public_menu_hides_combo_when_any_component_is_unavailable(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'combo-demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Especiales',
            'sort_order' => 1,
        ]);

        $availableProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Hamburguesa',
            'description' => null,
            'price' => 18,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $hiddenProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Gaseosa',
            'description' => null,
            'price' => 6,
            'is_available' => false,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo oculto',
            'description' => 'No debe mostrarse',
            'price' => 22,
            'is_available' => true,
        ]);

        $combo->comboItems()->createMany([
            ['product_id' => $availableProduct->id, 'quantity' => 1, 'sort_order' => 1],
            ['product_id' => $hiddenProduct->id, 'quantity' => 1, 'sort_order' => 2],
        ]);

        $response = $this->get('/m/combo-demo');

        $response->assertOk();
        $response->assertDontSee('Combo oculto', false);
        $response->assertDontSee('Combos', false);
    }

    public function test_public_menu_qr_disables_cart_when_table_already_has_an_active_order(): void
    {
        $user = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'mesa-ocupada-demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Entradas',
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Empanada criolla',
            'description' => 'Horneada',
            'price' => 12.00,
            'image_path' => null,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'capacity' => 4,
            'status' => Table::STATUS_OCCUPIED,
        ]);

        Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 0,
            'subtotal_before_discounts' => 0,
            'discount_total' => 0,
        ]);

        $response = $this->get(route('menu.table', ['restaurant' => $restaurant, 'qr' => $table->qr_code]));

        $response->assertOk();
        $response->assertSee('Pedido desde 1', false);
        $response->assertSee('Esta mesa ya tiene una orden activa', false);
        $response->assertDontSee('id="cart-toggle"', false);
        $response->assertDontSee('data-order-url=', false);
        $response->assertDontSee('data-add-to-cart', false);
    }
}
