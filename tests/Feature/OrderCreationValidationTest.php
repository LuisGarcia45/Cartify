<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationValidationTest extends TestCase
{
    use RefreshDatabase;

    private function makeSetup(): array
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name'          => 'Category',
        ]);
        $product = Product::create([
            'restaurant_id' => $restaurant->id,
            'category_id'   => $category->id,
            'name'          => 'Product',
            'price'         => 20.00,
            'is_available'  => true,
            'tracks_stock'  => false,
        ]);
        $table = Table::factory()->available()->create(['restaurant_id' => $restaurant->id]);

        return compact('restaurant', 'product', 'table');
    }

    /** @test */
    public function order_fails_when_item_type_missing(): void
    {
        ['restaurant' => $restaurant, 'product' => $product, 'table' => $table] = $this->makeSetup();

        $response = $this->postJson(route('order.store', $restaurant), [
            'table_qr' => $table->qr_code,
            'items'    => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.item_type']);
    }

    /** @test */
    public function order_succeeds_with_explicit_item_type(): void
    {
        ['restaurant' => $restaurant, 'product' => $product, 'table' => $table] = $this->makeSetup();

        $response = $this->postJson(route('order.store', $restaurant), [
            'table_qr' => $table->qr_code,
            'items'    => [['item_type' => 'product', 'product_id' => $product->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
    }
}
