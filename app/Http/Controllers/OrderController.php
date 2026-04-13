<?php

namespace App\Http\Controllers;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Combo;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\OrderPricingService;
use App\Services\ProductInventoryService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class OrderController extends Controller
{
    
    public function store(Request $request, Restaurant $restaurant)
    {
        if (! $restaurant->user || ! $restaurant->user->hasFeature(User::FEATURE_SELF_ORDERING)) {
            return response()->json([
                'success' => false,
                'message' => 'Este restaurante no tiene habilitados los pedidos autonomos.',
            ], 403);
        }

        $validated = $request->validate([
            'table_qr' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.item_type' => 'nullable|in:product,combo',
            'items.*.product_id' => [
                'nullable',
                'integer',
                'required_if:items.*.item_type,product',
                Rule::exists(Product::class, 'id')->where(fn ($query) => $query->whereIn(
                    'category_id',
                    $restaurant->categories()->select('id')
                )),
            ],
            'items.*.combo_id' => [
                'nullable',
                'integer',
                'required_if:items.*.item_type,combo',
                Rule::exists(Combo::class, 'id')->where(fn ($query) => $query->where('restaurant_id', $restaurant->id)),
            ],
            'items.*.quantity' => 'required|integer|min:1|max:99',
            'items.*.notes' => 'nullable|string|max:200',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $table = $restaurant->tables()
                ->where('qr_code', $validated['table_qr'])
                ->lockForUpdate()
                ->firstOrFail();

            $table->ensureCanCreateOrder();

            $inventory = app(ProductInventoryService::class);
            $pricing = app(OrderPricingService::class);
            $items = collect($validated['items'])
                ->map(function (array $item) {
                    $item['item_type'] = (string) ($item['item_type'] ?? 'product');

                    return $item;
                })
                ->all();
            $combos = $inventory->restaurantCombosForItems($restaurant, $items);
            $products = $inventory->restaurantProductsForItems($restaurant, $items, true, $combos);
            $requestedQuantities = $inventory->requestedQuantities($items, $combos);

            $inventory->validateRequestedCombos($combos, $items);
            $inventory->validateRequestedProducts($products, $requestedQuantities);

            // Crear la orden
            $order = $restaurant->orders()->create([
                'table_id' => $table->id,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'total' => 0,
                'subtotal_before_discounts' => 0,
                'discount_total' => 0,
            ]);

            foreach ($items as $item) {
                if (($item['item_type'] ?? 'product') === 'combo') {
                    $combo = $combos->get((int) $item['combo_id']);
                    $unitPrice = (float) $combo->price;

                    $order->items()->create(OrderItem::creationAttributes([
                        'combo_id' => $combo->id,
                        'item_type' => OrderItem::TYPE_COMBO,
                        'item_name' => $combo->name,
                        'quantity' => $item['quantity'],
                        'unit_price' => $unitPrice,
                        'subtotal' => round($unitPrice * (int) $item['quantity'], 2),
                        'notes' => $item['notes'] ?? null,
                    ]));

                    continue;
                }

                $product = $products->get((int) $item['product_id']);
                $unitPrice = (float) $product->price;

                $order->items()->create(OrderItem::creationAttributes([
                    'product_id' => $product->id,
                    'item_type' => OrderItem::TYPE_PRODUCT,
                    'item_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => round($unitPrice * (int) $item['quantity'], 2),
                    'notes' => $item['notes'] ?? null,
                ]));
            }

            $inventory->decrementTrackedStock($products, $requestedQuantities);

            $pricing->syncOrderTotals($order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']));
            $order->refresh();

            $pricingSummary = [
                'total' => (float) $order->total,
            ];

            // Marcar la mesa como ocupada
            $table->markAsOccupied();

            DB::commit();

            event(new RestaurantOrdersUpdated((int) $restaurant->id, (int) $order->id, 'created'));

            return response()->json([
                'success' => true,
                'message' => 'Pedido enviado exitosamente',
                'order_number' => $order->order_number,
                'total' => number_format($pricingSummary['total'], 2),
            ]);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();

            throw $e;
        } catch (DomainException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (RuntimeException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            
            return response()->json([
                'success' => false,
                'message' => 'No se pudo procesar el pedido en este momento.',
            ], 422);
        }
    }

    /**
     * ========================================
     * MÉTODOS PRIVADOS (requieren autenticación)
     * ========================================
     */

    /**
     * Mostrar todas las órdenes del restaurante
     */
    public function index()
    {
        return view('orders.index');
    }

    /**
     * Mostrar detalle de una orden
     */
    public function show(Order $order)
    {
        // Verificar que la orden pertenece al restaurante del usuario
        if ($order->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        return view('orders.show', compact('order'));
    }

    /**
     * Cambiar el estado de una orden
     */
    public function updateStatus(Request $request, Order $order)
    {
        // Verificar autorización
        if ($order->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:confirmed,preparing,ready,delivered,paid,cancelled',
        ]);

        $status = $validated['status'];

        if ($status === 'paid') {
            return redirect()
                ->route('payments.index')
                ->with('error', 'Registra el cobro desde Cobros para exigir entrega y método de pago.');
        }

        try {
            $order->transitionTo($status, (int) Auth::id());
        } catch (\DomainException | \InvalidArgumentException $exception) {
            return back()->withErrors(['error' => $exception->getMessage()]);
        }

        $message = match ($status) {
            'confirmed' => 'Orden confirmada',
            'preparing' => 'Orden en preparación',
            'ready' => 'Orden lista',
            'delivered' => 'Orden entregada',
            'cancelled' => 'Orden cancelada',
            default => 'Estado actualizado',
        };

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, $status));

        return back()->with('success', $message);
    }

    /**
     * Marcar orden como pagada y cerrar cuenta
     */
    public function markAsPaid(Order $order)
    {
        // Verificar autorización
        if ($order->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        return redirect()
            ->route('payments.index')
            ->with('error', 'Registra el cobro desde Cobros para exigir entrega y método de pago.');
    }

    /**
     * Cancelar orden
     */
    public function cancel(Order $order)
    {
        // Verificar autorización
        if ($order->restaurant_id !== Auth::user()->restaurant->id) {
            abort(403);
        }

        try {
            $order->cancel((int) Auth::id());
        } catch (\DomainException $exception) {
            return back()->withErrors(['error' => $exception->getMessage()]);
        }

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, 'cancelled'));

        return back()->with('success', 'Orden cancelada');
    }
}