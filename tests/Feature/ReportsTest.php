<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Combo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_include_payment_method_and_cashier_data(): void
    {
        $user = User::factory()->professional()->create(['name' => 'Caja Uno']);

        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'reports-demo',
            'name' => 'Reportes Demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe pasado',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '3',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'order_number' => '#AA10',
            'status' => 'delivered',
            'total' => 16.00,
            'created_at' => now()->subMinutes(25),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 8.00,
            'subtotal' => 16.00,
            'notes' => null,
        ]);

        $order->markAsPaid($user->id, 'yape');

        $secondOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'order_number' => '#ZZ99',
            'status' => 'delivered',
            'total' => 8.00,
            'created_at' => now()->subMinutes(15),
        ]);

        OrderItem::create([
            'order_id' => $secondOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 8.00,
            'subtotal' => 8.00,
            'notes' => null,
        ]);

        $secondOrder->markAsPaid($user->id, 'cash');

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo desayuno',
            'description' => null,
            'price' => 14.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'sort_order' => 1,
        ]);

        $comboOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'order_number' => '#CB10',
            'status' => 'delivered',
            'total' => 28.00,
            'created_at' => now()->subMinutes(10),
        ]);

        OrderItem::create([
            'order_id' => $comboOrder->id,
            'combo_id' => $combo->id,
            'quantity' => 2,
            'unit_price' => 14.00,
            'subtotal' => 28.00,
            'notes' => null,
        ]);

        $comboOrder->markAsPaid($user->id, 'cash');

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Cobros por Método de Pago');
        $response->assertSee('Yape');
        $response->assertSee('Cobros por Cajero');
        $response->assertSee('Caja Uno');
        $response->assertSee('Tiempo promedio de cobro');
        $response->assertSee('Cobros del período');
        $response->assertSee('Top 10 Combos');
        $response->assertSee('Combo desayuno');
        $response->assertSee('paid-orders-table', false);
        $response->assertSee(route('reports.data'), false);

        $tableDataResponse = $this->actingAs($user)->getJson(route('reports.data').'?'.http_build_query([
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'table_search' => 'zz99',
            'search' => ['value' => 'zz99', 'regex' => 'false'],
            'columns' => [
                ['data' => 'order_number', 'name' => 'orders.order_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'table_number', 'name' => 'table_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'created_at', 'name' => 'orders.created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'paid_at', 'name' => 'orders.paid_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'payment_method', 'name' => 'payment_method', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'cashier_name', 'name' => 'cashier_name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'total', 'name' => 'orders.total', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ],
            'order' => [
                ['column' => 3, 'dir' => 'desc'],
            ],
        ]));

        $tableDataResponse->assertOk();
        $tableDataResponse->assertJsonPath('recordsFiltered', 1);
        $tableDataResponse->assertJsonPath('data.0.order_number', '#ZZ99');
    }

    public function test_reports_exports_respect_filters(): void
    {
        $user = User::factory()->professional()->create(['name' => 'Caja Uno']);

        $currentStart = now()->startOfMonth();
        $currentEnd = now()->endOfMonth();
        $currentPeriodDay = $currentStart->copy()->addDays(10)->setTime(14, 15);
        $previousPeriodDay = $currentStart->copy()->subDays(5);
        $currentRangeDays = $currentStart->copy()->startOfDay()->diffInDays($currentEnd->copy()->startOfDay()) + 1;
        $expectedPreviousStart = $currentStart->copy()->subDay()->subDays($currentRangeDays - 1)->startOfDay();

        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'reports-export-demo',
            'name' => 'Export Demo',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'General',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Tonica',
            'description' => null,
            'price' => 12.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '9',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'total' => 12.00,
            'created_at' => $currentPeriodDay->copy(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 12.00,
            'subtotal' => 12.00,
            'notes' => null,
            'created_at' => $currentPeriodDay->copy(),
            'updated_at' => $currentPeriodDay->copy(),
        ]);

        $order->markAsPaid($user->id, 'cash');
        $order->created_at = $currentPeriodDay->copy();
        $order->paid_at = $currentPeriodDay->copy()->addMinutes(35);
        $order->updated_at = $currentPeriodDay->copy()->addMinutes(35);
        $order->saveQuietly();

        $previousOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'total' => 24.00,
            'created_at' => $previousPeriodDay->copy()->setTime(13, 10),
        ]);

        OrderItem::create([
            'order_id' => $previousOrder->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 12.00,
            'subtotal' => 24.00,
            'notes' => null,
            'created_at' => $previousPeriodDay->copy()->setTime(13, 10),
            'updated_at' => $previousPeriodDay->copy()->setTime(13, 10),
        ]);

        $previousOrder->markAsPaid($user->id, 'cash');
        $previousOrder->created_at = $previousPeriodDay->copy()->setTime(13, 10);
        $previousOrder->paid_at = $previousPeriodDay->copy()->setTime(13, 55);
        $previousOrder->updated_at = $previousPeriodDay->copy()->setTime(13, 55);
        $previousOrder->saveQuietly();

        $excel = $this->actingAs($user)->get(route('reports.export-excel', [
            'start_date' => $currentStart->format('Y-m-d'),
            'end_date' => $currentEnd->format('Y-m-d'),
            'payment_method' => 'cash',
            'cashier' => $user->id,
        ]));

        $excel->assertOk();
        $excel->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');
        $excelContent = $excel->streamedContent();
        $this->assertStringContainsString('Export Demo', $excelContent);
        $this->assertStringContainsString('Efectivo', $excelContent);
        $this->assertStringContainsString('Hoja 1 - Resumen Ejecutivo', $excelContent);
        $this->assertStringContainsString('Comparacion contra periodo anterior', $excelContent);
        $this->assertStringContainsString($expectedPreviousStart->format('Y-m-d'), $excelContent);
        $this->assertStringContainsString('Conclusiones automaticas', $excelContent);
        $this->assertStringContainsString('Ranking de dias fuertes', $excelContent);
        $this->assertStringContainsString('Hoja 2 - Detalle Operativo', $excelContent);
        $this->assertStringContainsString('ROJO', $excelContent);
        $this->assertStringNotContainsString('>Barra<', $excelContent);

        $pdf = $this->actingAs($user)->get(route('reports.export-pdf', [
            'start_date' => $currentStart->format('Y-m-d'),
            'end_date' => $currentEnd->format('Y-m-d'),
            'payment_method' => 'cash',
            'cashier' => $user->id,
        ]));

        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');
    }

    public function test_reports_ignore_invalid_cashier_filters_without_crashing(): void
    {
        $user = User::factory()->professional()->create(['name' => 'Caja Uno']);

        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'reports-invalid-cashier-demo',
            'name' => 'Reportes Filtro Invalido',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe pasado',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '3',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'order_number' => '#AA10',
            'status' => 'delivered',
            'total' => 16.00,
            'created_at' => now()->subMinutes(25),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 8.00,
            'subtotal' => 16.00,
            'notes' => null,
        ]);

        $order->markAsPaid($user->id, 'yape');

        $response = $this->actingAs($user)->get(route('reports.index', [
            'cashier' => '999999',
            'payment_method' => 'metodo-invalido',
        ]));

        $response->assertOk();
        $response->assertSee('Cobros por Cajero');
        $response->assertSee('Todos');

        $tableDataResponse = $this->actingAs($user)->getJson(route('reports.data').'?'.http_build_query([
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'cashier' => '1abc',
            'payment_method' => 'metodo-invalido',
            'columns' => [
                ['data' => 'order_number', 'name' => 'orders.order_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'table_number', 'name' => 'table_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'created_at', 'name' => 'orders.created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'paid_at', 'name' => 'orders.paid_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'payment_method', 'name' => 'payment_method', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'cashier_name', 'name' => 'cashier_name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'total', 'name' => 'orders.total', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ],
            'order' => [
                ['column' => 3, 'dir' => 'desc'],
            ],
        ]));

        $tableDataResponse->assertOk();
        $tableDataResponse->assertJsonPath('recordsTotal', 1);
        $tableDataResponse->assertJsonPath('recordsFiltered', 1);
        $tableDataResponse->assertJsonPath('data.0.order_number', '#AA10');
    }

    public function test_reports_keep_historical_product_and_combo_names_after_catalog_deletion(): void
    {
        $user = User::factory()->professional()->create(['name' => 'Caja Uno']);

        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'reports-history-demo',
            'name' => 'Reportes Historicos',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Especiales',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe pasado',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $combo = Combo::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Combo brunch',
            'description' => null,
            'price' => 18.00,
            'is_available' => true,
        ]);

        $combo->comboItems()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'sort_order' => 1,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '5',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $productOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'total' => 8.00,
            'created_at' => now()->subMinutes(15),
        ]);

        OrderItem::create([
            'order_id' => $productOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 8.00,
            'subtotal' => 8.00,
            'notes' => null,
        ]);

        $productOrder->markAsPaid($user->id, 'cash');

        $comboOrder = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'total' => 18.00,
            'created_at' => now()->subMinutes(10),
        ]);

        OrderItem::create([
            'order_id' => $comboOrder->id,
            'combo_id' => $combo->id,
            'quantity' => 1,
            'unit_price' => 18.00,
            'subtotal' => 18.00,
            'notes' => null,
        ]);

        $comboOrder->markAsPaid($user->id, 'cash');

        $combo->delete();
        $product->delete();

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Cafe pasado');
        $response->assertSee('Combo brunch');
    }

    public function test_reports_render_without_item_name_column_for_legacy_databases(): void
    {
        $user = User::factory()->professional()->create(['name' => 'Caja Uno']);

        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'reports-legacy-schema',
            'name' => 'Reportes Legacy',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'General',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cafe sin historial',
            'description' => null,
            'price' => 9.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '6',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $order = Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'delivered',
            'total' => 9.00,
            'created_at' => now()->subMinutes(20),
        ]);

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('item_name');
        });

        DB::table('order_items')->insert([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'combo_id' => null,
            'item_type' => OrderItem::TYPE_PRODUCT,
            'quantity' => 1,
            'unit_price' => 9.00,
            'subtotal' => 9.00,
            'notes' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $order->markAsPaid($user->id, 'cash');

        $response = $this->actingAs($user)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Cafe sin historial');
    }

    public function test_reports_and_exports_use_the_active_restaurant_context_in_multi_branch_accounts(): void
    {
        $user = User::factory()->complete()->create(['name' => 'Owner Multi']);

        $restaurantA = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'sede-centro',
            'name' => 'Sede Centro',
        ]);

        $restaurantB = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'sede-costa',
            'name' => 'Sede Costa',
        ]);

        $categoryA = Category::create([
            'restaurant_id' => $restaurantA->id,
            'name' => 'Centro',
            'sort_order' => 1,
        ]);

        $categoryB = Category::create([
            'restaurant_id' => $restaurantB->id,
            'name' => 'Costa',
            'sort_order' => 1,
        ]);

        $productA = Product::create([
            'category_id' => $categoryA->id,
            'name' => 'Cafe Centro',
            'description' => null,
            'price' => 8.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $productB = Product::create([
            'category_id' => $categoryB->id,
            'name' => 'Cafe Costa',
            'description' => null,
            'price' => 11.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        $tableA = Table::create([
            'restaurant_id' => $restaurantA->id,
            'number' => '1',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $tableB = Table::create([
            'restaurant_id' => $restaurantB->id,
            'number' => '9',
            'status' => 'occupied',
            'capacity' => 4,
        ]);

        $orderA = Order::create([
            'restaurant_id' => $restaurantA->id,
            'table_id' => $tableA->id,
            'order_number' => '#CENTRO',
            'status' => 'delivered',
            'total' => 8.00,
            'created_at' => now()->subMinutes(20),
        ]);

        OrderItem::create([
            'order_id' => $orderA->id,
            'product_id' => $productA->id,
            'quantity' => 1,
            'unit_price' => 8.00,
            'subtotal' => 8.00,
            'notes' => null,
        ]);

        $orderA->markAsPaid($user->id, 'cash');

        $orderB = Order::create([
            'restaurant_id' => $restaurantB->id,
            'table_id' => $tableB->id,
            'order_number' => '#COSTA',
            'status' => 'delivered',
            'total' => 11.00,
            'created_at' => now()->subMinutes(10),
        ]);

        OrderItem::create([
            'order_id' => $orderB->id,
            'product_id' => $productB->id,
            'quantity' => 1,
            'unit_price' => 11.00,
            'subtotal' => 11.00,
            'notes' => null,
        ]);

        $orderB->markAsPaid($user->id, 'yape');

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantB->id]);

        $response = $this->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Sede Costa', false);
        $response->assertSee('Cafe Costa', false);
        $response->assertDontSee('Cafe Centro', false);

        $dataResponse = $this->getJson(route('reports.data').'?'.http_build_query([
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'columns' => [
                ['data' => 'order_number', 'name' => 'orders.order_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'table_number', 'name' => 'table_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'created_at', 'name' => 'orders.created_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'paid_at', 'name' => 'orders.paid_at', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'payment_method', 'name' => 'payment_method', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'cashier_name', 'name' => 'cashier_name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ['data' => 'total', 'name' => 'orders.total', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ],
            'order' => [
                ['column' => 3, 'dir' => 'desc'],
            ],
        ]));

        $dataResponse->assertOk();
        $dataResponse->assertJsonPath('recordsTotal', 1);
        $dataResponse->assertJsonPath('data.0.order_number', '#COSTA');

        $excel = $this->get(route('reports.export-excel', [
            'start_date' => now()->subDay()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
        ]));

        $excel->assertOk();
        $excelContent = $excel->streamedContent();
        $this->assertStringContainsString('Sede Costa', $excelContent);
        $this->assertStringContainsString('Cafe Costa', $excelContent);
        $this->assertStringNotContainsString('Cafe Centro', $excelContent);
    }

    public function test_reports_export_pending_orders_uses_local_timezone_boundaries(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-04-03 12:00:00', config('app.timezone')));

        try {
            $user = User::factory()->professional()->create(['name' => 'Caja Lima']);

            $restaurant = Restaurant::factory()->create([
                'user_id' => $user->id,
                'slug' => 'reports-timezone-demo',
                'name' => 'Reportes Lima',
            ]);

            $table = Table::create([
                'restaurant_id' => $restaurant->id,
                'number' => '4',
                'status' => 'occupied',
                'capacity' => 4,
            ]);

            $includedCreatedAt = Carbon::parse('2026-04-03 00:15:00', config('app.timezone'))->utc();
            $excludedCreatedAt = Carbon::parse('2026-04-02 23:45:00', config('app.timezone'))->utc();

            $includedOrder = Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'status' => 'pending',
                'total' => 15.00,
            ]);

            $includedOrder->forceFill([
                'created_at' => $includedCreatedAt,
                'updated_at' => $includedCreatedAt,
            ])->saveQuietly();

            $excludedOrder = Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'status' => 'pending',
                'total' => 18.00,
            ]);

            $excludedOrder->forceFill([
                'created_at' => $excludedCreatedAt,
                'updated_at' => $excludedCreatedAt,
            ])->saveQuietly();

            $excel = $this->actingAs($user)->get(route('reports.export-excel', [
                'start_date' => '2026-04-03',
                'end_date' => '2026-04-03',
            ]));

            $excel->assertOk();

            $normalizedContent = preg_replace('/\s+/', ' ', $excel->streamedContent());

            $this->assertStringContainsString('Pendientes hoy</strong></td> <td>1</td>', $normalizedContent);
        } finally {
            Carbon::setTestNow();
        }
    }
}