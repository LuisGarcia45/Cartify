<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderItemHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_item_keeps_display_name_after_product_is_deleted(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Fondos',
            'sort_order' => 1,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '7',
            'status' => 'available',
            'capacity' => 4,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Lomo saltado',
            'description' => null,
            'price' => 32.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'paid',
            'total' => 32.00,
            'paid_at' => now(),
        ]);

        $item = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'item_name' => $product->name,
            'quantity' => 1,
            'unit_price' => 32.00,
            'subtotal' => 32.00,
            'notes' => null,
        ]);

        $product->delete();

        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'product_id' => null,
            'item_name' => 'Lomo saltado',
        ]);

        $this->assertSame('Lomo saltado', $item->fresh()->display_name);
    }
}