<?php

namespace Tests\Feature;

use App\Livewire\MenuCategoriesPanel;
use App\Livewire\MenuCombosPanel;
use App\Livewire\MenuCategoryProductsPanel;
use App\Models\Category;
use App\Models\Combo;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class MenuPanelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_index_renders_livewire_categories_panel(): void
    {
        [$user] = $this->menuContext();

        $this->actingAs($user)
            ->get(route('menu.index'))
            ->assertOk()
            ->assertSeeLivewire('menu-categories-panel')
            ->assertSeeLivewire('menu-combos-panel');
    }

    public function test_menu_category_renders_livewire_products_panel(): void
    {
        [$user, , $category] = $this->menuContext();

        $this->actingAs($user)
            ->get(route('menu.category', $category))
            ->assertOk()
            ->assertSeeLivewire('menu-category-products-panel');
    }

    public function test_menu_categories_panel_deletes_category_without_reload(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Menu Demo',
            'slug' => 'menu-demo-delete',
        ]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Categoria Temporal',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(MenuCategoriesPanel::class, ['restaurantId' => $restaurant->id])
            ->call('deleteCategory', $category->id)
            ->assertDontSee($category->name);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_menu_categories_panel_creates_category_without_reload(): void
    {
        [$user, $restaurant] = $this->menuContext();

        Livewire::actingAs($user)
            ->test(MenuCategoriesPanel::class, ['restaurantId' => $restaurant->id])
            ->set('newCategoryName', 'Postres')
            ->set('newCategoryIcon', 'mdi:cake-variant')
            ->set('newCategoryAccentColor', '#be185d')
            ->call('storeCategory')
            ->assertSee('Postres');

        $this->assertDatabaseHas('categories', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres',
            'icon' => 'mdi:cake-variant',
            'accent_color' => '#be185d',
        ]);
    }

    public function test_menu_categories_panel_assigns_next_sort_order_after_existing_categories(): void
    {
        [$user, $restaurant] = $this->menuContext();

        Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Fondos',
            'sort_order' => 5,
        ]);

        Livewire::actingAs($user)
            ->test(MenuCategoriesPanel::class, ['restaurantId' => $restaurant->id])
            ->set('newCategoryName', 'Postres')
            ->call('storeCategory')
            ->assertSee('Postres');

        $this->assertDatabaseHas('categories', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres',
            'sort_order' => 6,
        ]);
    }

    public function test_menu_categories_panel_updates_category_without_reload(): void
    {
        [$user, $restaurant, $category] = $this->menuContext();

        Livewire::actingAs($user)
            ->test(MenuCategoriesPanel::class, ['restaurantId' => $restaurant->id])
            ->call('startEditingCategory', $category->id)
            ->set('editingCategoryName', 'Fondos')
            ->set('editingCategoryIcon', 'mdi:food-steak')
            ->set('editingCategoryAccentColor', '#dc2626')
            ->call('updateCategory')
            ->assertSee('Fondos');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Fondos',
            'icon' => 'mdi:food-steak',
            'accent_color' => '#dc2626',
        ]);
    }

    public function test_classic_menu_category_store_persists_visual_metadata(): void
    {
        [$user, $restaurant] = $this->menuContext();

        $this->actingAs($user)
            ->post(route('menu.categories.store'), [
                'name' => 'Postres clasicos',
                'icon' => 'mdi:cupcake-outline',
                'accent_color' => '#BE185D',
            ])
            ->assertRedirect(route('menu.index'));

        $this->assertDatabaseHas('categories', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres clasicos',
            'icon' => 'mdi:cake-variant',
            'accent_color' => '#be185d',
        ]);
    }

    public function test_classic_menu_category_update_persists_visual_metadata(): void
    {
        [$user, $restaurant, $category] = $this->menuContext();

        $this->actingAs($user)
            ->put(route('menu.categories.update', $category), [
                'name' => 'Fondos clasicos',
                'icon' => 'mdi:food-steak',
                'accent_color' => '#DC2626',
            ])
            ->assertRedirect(route('menu.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'restaurant_id' => $restaurant->id,
            'name' => 'Fondos clasicos',
            'icon' => 'mdi:food-steak',
            'accent_color' => '#dc2626',
        ]);
    }

    public function test_classic_menu_product_update_preserves_existing_flags_when_omitted(): void
    {
        [$user, , $category, $product] = $this->menuContext();

        $product->update([
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 9,
        ]);

        $this->actingAs($user)
            ->put(route('menu.products.update', $product), [
                'name' => 'Tequeños clasicos',
                'description' => 'Receta ajustada',
                'price' => '19.50',
            ])
            ->assertRedirect(route('menu.category', $category));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Tequeños clasicos',
            'description' => 'Receta ajustada',
            'price' => 19.50,
            'is_available' => true,
            'tracks_stock' => true,
            'stock_quantity' => 9,
        ]);
    }

    public function test_menu_categories_panel_rejects_stale_restaurant_after_switching_active_restaurant(): void
    {
        [$user, $restaurantA, $categoryA, $productA, $restaurantB] = $this->multiRestaurantMenuContext();

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(MenuCategoriesPanel::class, ['restaurantId' => $restaurantA->id]);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        try {
            $instance->newCategoryName = 'Postres nocturnos';
            $instance->storeCategory();

            $this->fail('Expected stale categories component to abort.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseMissing('categories', [
            'restaurant_id' => $restaurantA->id,
            'name' => 'Postres nocturnos',
        ]);
    }
    public function test_menu_category_products_panel_toggles_availability_without_reload(): void
    {
        [$user, , $category, $product] = $this->menuContext();

        Livewire::actingAs($user)
            ->test(MenuCategoryProductsPanel::class, ['categoryId' => $category->id])
            ->call('toggleAvailability', $product->id)
            ->assertSee('No disponible');

        $this->assertFalse($product->fresh()->is_available);
    }

    public function test_menu_category_products_panel_deletes_product_without_reload(): void
    {
        [$user, , $category, $product] = $this->menuContext();

        Livewire::actingAs($user)
            ->test(MenuCategoryProductsPanel::class, ['categoryId' => $category->id])
            ->call('deleteProduct', $product->id)
            ->assertDontSee($product->name);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_menu_category_products_panel_creates_product_without_reload(): void
    {
        [$user, , $category] = $this->menuContext();

        Livewire::actingAs($user)
            ->test(MenuCategoryProductsPanel::class, ['categoryId' => $category->id])
            ->set('newProductName', 'Limonada')
            ->set('newProductDescription', 'Natural')
            ->set('newProductPrice', '9.50')
            ->set('newProductIsAvailable', true)
            ->set('newProductTracksStock', true)
            ->set('newProductStockQuantity', 12)
            ->call('storeProduct')
            ->assertSee('Limonada');

        $this->assertDatabaseHas('products', [
            'category_id' => $category->id,
            'name' => 'Limonada',
            'tracks_stock' => true,
            'stock_quantity' => 12,
        ]);
    }

    public function test_menu_category_products_panel_updates_product_without_reload(): void
    {
        [$user, , $category, $product] = $this->menuContext();

        Livewire::actingAs($user)
            ->test(MenuCategoryProductsPanel::class, ['categoryId' => $category->id])
            ->call('startEditingProduct', $product->id)
            ->set('editingProductName', 'Tequeños XL')
            ->set('editingProductDescription', 'Con doble salsa')
            ->set('editingProductPrice', '22.00')
            ->set('editingProductIsAvailable', false)
            ->set('editingProductTracksStock', true)
            ->set('editingProductStockQuantity', 6)
            ->call('updateProduct')
            ->assertSee('Tequeños XL')
            ->assertSee('No disponible');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Tequeños XL',
            'description' => 'Con doble salsa',
            'price' => 22.00,
            'is_available' => false,
            'tracks_stock' => true,
            'stock_quantity' => 6,
        ]);
    }

    public function test_menu_category_products_panel_rejects_stale_category_after_switching_active_restaurant(): void
    {
        [$user, $restaurantA, $categoryA, $productA, $restaurantB] = $this->multiRestaurantMenuContext();

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(MenuCategoryProductsPanel::class, ['categoryId' => $categoryA->id]);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        try {
            $instance->newProductName = 'Producto fantasma';
            $instance->newProductDescription = 'No debe guardarse';
            $instance->newProductPrice = '13.50';
            $instance->storeProduct();

            $this->fail('Expected stale category products component to abort.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseMissing('products', [
            'category_id' => $categoryA->id,
            'name' => 'Producto fantasma',
        ]);
    }

    public function test_menu_combos_panel_creates_combo_without_reload(): void
    {
        [$user, $restaurant, $category, $product] = $this->menuContext();

        $drink = Product::create([
            'category_id' => $category->id,
            'name' => 'Chicha morada',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Livewire::actingAs($user)
            ->test(MenuCombosPanel::class, ['restaurantId' => $restaurant->id])
            ->set('newComboName', 'Combo almuerzo')
            ->set('newComboDescription', 'Fondo más bebida')
            ->set('newComboPrice', '29.90')
            ->set('newComboItems', [
                ['product_id' => (string) $product->id, 'quantity' => 1],
                ['product_id' => (string) $drink->id, 'quantity' => 1],
            ])
            ->call('storeCombo')
            ->assertSee('Combo almuerzo');

        $combo = Combo::query()->where('restaurant_id', $restaurant->id)->first();

        $this->assertNotNull($combo);
        $this->assertDatabaseHas('combo_items', [
            'combo_id' => $combo->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('combo_items', [
            'combo_id' => $combo->id,
            'product_id' => $drink->id,
            'quantity' => 1,
        ]);
    }

    public function test_menu_combos_panel_assigns_next_sort_order_after_existing_combos(): void
    {
        [$user, $restaurant, $category, $product] = $this->menuContext();

        Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo previo',
            'description' => null,
            'price' => 19.90,
            'is_available' => true,
            'sort_order' => 4,
        ]);

        Livewire::actingAs($user)
            ->test(MenuCombosPanel::class, ['restaurantId' => $restaurant->id])
            ->set('newComboName', 'Combo almuerzo')
            ->set('newComboDescription', 'Fondo base')
            ->set('newComboPrice', '29.90')
            ->set('newComboItems', [
                ['product_id' => (string) $product->id, 'quantity' => 1],
            ])
            ->call('storeCombo')
            ->assertSee('Combo almuerzo');

        $this->assertDatabaseHas('combos', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo almuerzo',
            'sort_order' => 5,
        ]);
    }

    public function test_menu_combos_panel_updates_combo_without_reload(): void
    {
        [$user, $restaurant, $category, $product] = $this->menuContext();

        $drink = Product::create([
            'category_id' => $category->id,
            'name' => 'Limonada',
            'description' => null,
            'price' => 7.50,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo temporal',
            'description' => 'Inicial',
            'price' => 24.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'sort_order' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(MenuCombosPanel::class, ['restaurantId' => $restaurant->id])
            ->call('startEditingCombo', $combo->id)
            ->set('editingComboName', 'Combo actualizado')
            ->set('editingComboDescription', 'Con bebida')
            ->set('editingComboPrice', '31.50')
            ->set('editingComboItems', [
                ['product_id' => (string) $product->id, 'quantity' => 2],
                ['product_id' => (string) $drink->id, 'quantity' => 1],
            ])
            ->call('updateCombo')
            ->assertSee('Combo actualizado');

        $this->assertDatabaseHas('combos', [
            'id' => $combo->id,
            'name' => 'Combo actualizado',
            'price' => 31.50,
        ]);
        $this->assertDatabaseHas('combo_items', [
            'combo_id' => $combo->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_menu_combos_panel_rejects_products_from_another_restaurant(): void
    {
        [$user, $restaurant, $category, $product] = $this->menuContext();

        $otherUser = User::factory()->basic()->create();
        $otherRestaurant = Restaurant::factory()->create([
            'user_id' => $otherUser->id,
            'slug' => 'menu-otro-restaurante',
        ]);
        $otherCategory = Category::create([
            'restaurant_id' => $otherRestaurant->id,
            'name' => 'Ajeno',
            'sort_order' => 1,
        ]);
        $foreignProduct = Product::create([
            'category_id' => $otherCategory->id,
            'name' => 'Producto ajeno',
            'description' => null,
            'price' => 12.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Livewire::actingAs($user)
            ->test(MenuCombosPanel::class, ['restaurantId' => $restaurant->id])
            ->set('newComboName', 'Combo invalido')
            ->set('newComboDescription', 'No deberia guardar')
            ->set('newComboPrice', '19.90')
            ->set('newComboItems', [
                ['product_id' => (string) $product->id, 'quantity' => 1],
                ['product_id' => (string) $foreignProduct->id, 'quantity' => 1],
            ])
            ->call('storeCombo')
            ->assertHasErrors(['newComboItems.1.product_id']);

        $this->assertDatabaseMissing('combos', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo invalido',
        ]);
    }

    public function test_menu_combos_panel_rejects_stale_restaurant_after_switching_active_restaurant(): void
    {
        [$user, $restaurantA, $categoryA, $productA, $restaurantB] = $this->multiRestaurantMenuContext();

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(MenuCombosPanel::class, ['restaurantId' => $restaurantA->id]);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        try {
            $instance->newComboName = 'Combo obsoleto';
            $instance->newComboDescription = 'No deberia persistir';
            $instance->newComboPrice = '24.90';
            $instance->newComboItems = [
                ['product_id' => (string) $productA->id, 'quantity' => 1],
            ];
            $instance->storeCombo();

            $this->fail('Expected stale combos component to abort.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseMissing('combos', [
            'restaurant_id' => $restaurantA->id,
            'name' => 'Combo obsoleto',
        ]);
    }

    private function menuContext(): array
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Menu Demo',
            'slug' => 'menu-demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Entradas',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Tequeños',
            'description' => 'Con salsa',
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        return [$user, $restaurant, $category, $product];
    }

    private function multiRestaurantMenuContext(): array
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sucursal A',
            'slug' => 'menu-sucursal-a',
        ]);
        $restaurantB = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sucursal B',
            'slug' => 'menu-sucursal-b',
        ]);

        $categoryA = Category::create([
            'restaurant_id' => $restaurantA->id,
            'name' => 'Entradas',
            'sort_order' => 1,
        ]);

        $productA = Product::create([
            'category_id' => $categoryA->id,
            'name' => 'Tequeños',
            'description' => 'Con salsa',
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        return [$user, $restaurantA, $categoryA, $productA, $restaurantB];
    }
}