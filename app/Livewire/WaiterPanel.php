<?php

namespace App\Livewire;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\OrderItem;
use App\Models\Table;
use App\Services\OrderPricingService;
use App\Services\ProductInventoryService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use RuntimeException;

class WaiterPanel extends Component
{
    public ?int $activeRestaurantId = null;
    public $tables = [];
    public $products = [];
    public $combos = [];
    public $selectedTable = null;
    public $search = '';
    public $cart = []; // each item: [product_id, name, unit_price, quantity, subtotal, notes]
    public bool $hasManualDiscount = false;
    public string $manualDiscountName = 'Descuento manual';
    public string $manualDiscountType = OrderDiscount::TYPE_PERCENTAGE;
    public string $manualDiscountValue = '';
    public string $manualDiscountReason = '';

    protected function productQuery()
    {
        $restaurant = Auth::user()->restaurant;
        $searchPattern = $this->normalizedSearchPattern($this->search);

        return $restaurant->products()
            ->select('products.*')
            ->when($searchPattern !== null, function ($query) use ($searchPattern) {
                $query->whereRaw('LOWER(products.name) LIKE ?', [$searchPattern]);
            })
            ->orderBy('products.name');
    }

    protected function loadProducts(): void
    {
        if (! Auth::user()?->restaurant) {
            $this->products = collect();

            return;
        }

        $this->products = $this->productQuery()->get();
    }

    protected function loadCombos(): void
    {
        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            $this->combos = collect();

            return;
        }

        $searchPattern = $this->normalizedSearchPattern($this->search);

        $this->combos = $restaurant->combos()
            ->with(['comboItems.product.category'])
            ->when($searchPattern !== null, function ($query) use ($searchPattern) {
                $query->where(function ($builder) use ($searchPattern) {
                    $builder
                        ->whereRaw('LOWER(combos.name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(combos.description) LIKE ?', [$searchPattern]);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(fn ($combo) => $combo->comboItems->isNotEmpty())
            ->values();
    }

    protected function normalizedSearchPattern(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return '%'.mb_strtolower($value, 'UTF-8').'%';
    }

    protected function loadTables(): void
    {
        $restaurant = Auth::user()?->restaurant;
        $this->tables = $restaurant ? $restaurant->tables()->orderBy('number')->get() : collect();

        if ($this->selectedTable && ! collect($this->tables)->contains('id', (int) $this->selectedTable)) {
            $this->selectedTable = null;
        }
    }

    public function mount()
    {
        $this->syncRestaurantContext(true);
    }

    public function refreshTables(): void
    {
        $this->syncRestaurantContext(true);
    }

    public function updatedSearch(): void
    {
        $this->syncRestaurantContext();
        $this->loadProducts();
        $this->loadCombos();
    }

    /**
     * Método explícito para invocar la búsqueda (por Enter o botón)
     */
    public function searchProducts(): void
    {
        $this->syncRestaurantContext();
        $this->loadProducts();
        $this->loadCombos();
    }

    public function addToCart($productId): void
    {
        $this->syncRestaurantContext();
        $this->resetErrorBag('cart');

        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            return;
        }

        $inventory = app(ProductInventoryService::class);
        $product = $inventory->restaurantProduct($restaurant, (int) $productId);
        $currentQuantity = collect($this->cart)
            ->where('product_id', (int) $productId)
            ->sum('quantity');
        $message = $inventory->availabilityMessage($product, $currentQuantity + 1);

        if ($message) {
            $this->addError('cart', $message);
            $this->dispatch('notify', type: 'error', message: $message);
            $this->loadProducts();
            return;
        }

        foreach ($this->cart as &$item) {
            if (($item['item_type'] ?? OrderItem::TYPE_PRODUCT) === OrderItem::TYPE_PRODUCT && $item['product_id'] == $product->id) {
                $item['quantity'] += 1;
                $item['subtotal'] = round($item['quantity'] * $item['unit_price'], 2);
                $this->cart = array_values($this->cart);
                $this->dispatch('notify', type: 'success', message: 'Producto agregado al carrito.');
                return;
            }
        }

        $this->cart[] = [
            'item_type' => OrderItem::TYPE_PRODUCT,
            'product_id' => $product->id,
            'combo_id' => null,
            'name' => $product->name,
            'unit_price' => (float) $product->price,
            'quantity' => 1,
            'subtotal' => (float) $product->price,
            'notes' => '',
            'availability_key' => 'product-'.$product->id,
        ];

        $this->dispatch('notify', type: 'success', message: 'Producto agregado al carrito.');
    }

    public function addComboToCart($comboId): void
    {
        $this->syncRestaurantContext();
        $this->resetErrorBag('cart');

        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            return;
        }

        $inventory = app(ProductInventoryService::class);
        $combo = $inventory->restaurantCombo($restaurant, (int) $comboId);
        $currentQuantity = collect($this->cart)
            ->where('item_type', OrderItem::TYPE_COMBO)
            ->where('combo_id', (int) $comboId)
            ->sum('quantity');
        $message = $inventory->comboAvailabilityMessage($combo, $currentQuantity + 1);

        if ($message) {
            $this->addError('cart', $message);
            $this->dispatch('notify', type: 'error', message: $message);
            $this->loadCombos();

            return;
        }

        foreach ($this->cart as &$item) {
            if (($item['item_type'] ?? null) === OrderItem::TYPE_COMBO && (int) ($item['combo_id'] ?? 0) === (int) $combo->id) {
                $item['quantity'] += 1;
                $item['subtotal'] = round($item['quantity'] * $item['unit_price'], 2);
                $this->cart = array_values($this->cart);
                $this->dispatch('notify', type: 'success', message: 'Combo agregado al carrito.');

                return;
            }
        }

        $this->cart[] = [
            'item_type' => OrderItem::TYPE_COMBO,
            'product_id' => null,
            'combo_id' => $combo->id,
            'name' => $combo->name,
            'unit_price' => (float) $combo->price,
            'quantity' => 1,
            'subtotal' => (float) $combo->price,
            'notes' => '',
            'availability_key' => 'combo-'.$combo->id,
        ];

        $this->dispatch('notify', type: 'success', message: 'Combo agregado al carrito.');
    }

    public function removeFromCart($index): void
    {
        if (isset($this->cart[$index])) {
            unset($this->cart[$index]);
            $this->cart = array_values($this->cart);
        }
    }

    public function updateQuantity($index, $quantity): void
    {
        $this->syncRestaurantContext();

        if (isset($this->cart[$index])) {
            $this->resetErrorBag('cart');

            $restaurant = Auth::user()?->restaurant;

            if (! $restaurant) {
                return;
            }

            $inventory = app(ProductInventoryService::class);
            $requestedQuantity = max(1, (int) $quantity);
            $itemType = (string) ($this->cart[$index]['item_type'] ?? OrderItem::TYPE_PRODUCT);
            $message = null;

            if ($itemType === OrderItem::TYPE_COMBO) {
                $comboId = (int) ($this->cart[$index]['combo_id'] ?? 0);
                $combo = $inventory->restaurantCombo($restaurant, $comboId);
                $message = $inventory->comboAvailabilityMessage($combo, $requestedQuantity);

                if ($message) {
                    if (! $combo || ! $combo->canFulfillQuantity()) {
                        unset($this->cart[$index]);
                        $this->cart = array_values($this->cart);
                        $this->addError('cart', $message.' Se quitó del carrito.');
                        $this->dispatch('notify', type: 'error', message: $message.' Se quitó del carrito.');
                        $this->loadCombos();

                        return;
                    }

                    $this->addError('cart', $message.' Se ajustó la cantidad.');
                    $this->dispatch('notify', type: 'error', message: $message.' Se ajustó la cantidad.');
                    $requestedQuantity = max(1, $requestedQuantity - 1);
                }
            } else {
                $productId = (int) $this->cart[$index]['product_id'];
                $product = $inventory->restaurantProduct($restaurant, $productId);
                $message = $inventory->availabilityMessage($product, $requestedQuantity);

                if ($message) {
                    if (! $product || ! $product->is_available || ($product->usesStockTracking() && ! $product->hasStock())) {
                        unset($this->cart[$index]);
                        $this->cart = array_values($this->cart);
                        $this->addError('cart', $message.' Se quitó del carrito.');
                        $this->dispatch('notify', type: 'error', message: $message.' Se quitó del carrito.');
                        $this->loadProducts();

                        return;
                    }

                    $requestedQuantity = (int) $product->stock_quantity;
                    $this->addError('cart', $message.' Se ajustó la cantidad.');
                    $this->dispatch('notify', type: 'error', message: $message.' Se ajustó la cantidad.');
                }
            }

            $this->cart[$index]['quantity'] = $requestedQuantity;
            $this->cart[$index]['subtotal'] = round($this->cart[$index]['quantity'] * $this->cart[$index]['unit_price'], 2);
            $this->cart = array_values($this->cart);
        }
    }

    public function getCartAvailabilityMessagesProperty(): array
    {
        $this->syncRestaurantContext();

        if ($this->cart === []) {
            return [];
        }

        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            return [];
        }

        $inventory = app(ProductInventoryService::class);
        $combos = $inventory->restaurantCombosForItems($restaurant, $this->cart);
        $requestedQuantities = $inventory->requestedQuantities($this->cart, $combos);
        $products = $inventory->restaurantProductsForItems($restaurant, $this->cart, false, $combos);
        $messages = [];

        foreach ($this->cart as $item) {
            if (($item['item_type'] ?? OrderItem::TYPE_PRODUCT) !== OrderItem::TYPE_COMBO) {
                continue;
            }

            $message = $inventory->comboAvailabilityMessage($combos->get((int) ($item['combo_id'] ?? 0)), (int) ($item['quantity'] ?? 1));

            if ($message) {
                $messages[$item['availability_key']] = $message;
            }
        }

        foreach ($requestedQuantities as $productId => $quantity) {
            $message = $inventory->availabilityMessage($products->get((int) $productId), (int) $quantity);

            if ($message) {
                $messages['product-'.(int) $productId] = $message;
            }
        }

        return $messages;
    }

    public function getCartTotalProperty(): float
    {
        return (float) ($this->cartPricing['total'] ?? 0);
    }

    public function getCartSubtotalProperty(): float
    {
        return (float) ($this->cartPricing['subtotal'] ?? 0);
    }

    public function getCartDiscountTotalProperty(): float
    {
        return (float) ($this->cartPricing['discount_total'] ?? 0);
    }

    public function getCartPricingProperty(): array
    {
        $this->syncRestaurantContext();

        $pricing = app(OrderPricingService::class);
        $manualDiscount = $pricing->normalizeManualDiscount($this->manualDiscountPayload(), Auth::id());

        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            return [
                'subtotal' => 0.0,
                'discount_total' => 0.0,
                'total' => 0.0,
                'discounts' => [],
            ];
        }

        return $pricing->summarizeForRestaurant($restaurant, $this->cart, $manualDiscount);
    }

    public function getCartAppliedDiscountsProperty(): array
    {
        return $this->cartPricing['discounts'] ?? [];
    }

    public function removeManualDiscount(): void
    {
        $this->hasManualDiscount = false;
        $this->manualDiscountName = 'Descuento manual';
        $this->manualDiscountType = OrderDiscount::TYPE_PERCENTAGE;
        $this->manualDiscountValue = '';
        $this->manualDiscountReason = '';
    }

    public function createOrder(): void
    {
        $this->syncRestaurantContext();
        $this->resetErrorBag(['selectedTable', 'cart', 'manualDiscountValue']);

        $this->validate([
            'selectedTable' => 'required|exists:tables,id',
            'cart' => 'required|array|min:1',
            'hasManualDiscount' => 'boolean',
            'manualDiscountName' => 'nullable|string|max:120',
            'manualDiscountType' => 'required_if:hasManualDiscount,true|in:'.implode(',', OrderDiscount::TYPES),
            'manualDiscountValue' => 'nullable|required_if:hasManualDiscount,true|numeric|min:0.01',
            'manualDiscountReason' => 'nullable|string|max:500',
        ]);

        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            $this->addError('selectedTable', 'Debes seleccionar un restaurante activo.');

            return;
        }

        try {
            $inventory = app(ProductInventoryService::class);
            $pricing = app(OrderPricingService::class);
            $manualDiscount = $pricing->normalizeManualDiscount($this->manualDiscountPayload(), Auth::id());

            DB::transaction(function () use ($restaurant, $inventory, $pricing, $manualDiscount) {
                /** @var Table|null $table */
                $table = $restaurant->tables()
                    ->whereKey($this->selectedTable)
                    ->lockForUpdate()
                    ->first();

                if (! $table) {
                    throw new RuntimeException('Mesa no encontrada.');
                }

                $table->ensureCanCreateOrder();

                $combos = $inventory->restaurantCombosForItems($restaurant, $this->cart);
                $products = $inventory->restaurantProductsForItems($restaurant, $this->cart, true, $combos);
                $requestedQuantities = $inventory->requestedQuantities($this->cart, $combos);

                $inventory->validateRequestedCombos($combos, $this->cart);
                $inventory->validateRequestedProducts($products, $requestedQuantities);

                $order = Order::create([
                    'restaurant_id' => $restaurant->id,
                    'table_id' => $table->id,
                    'status' => 'pending',
                    'total' => 0,
                    'subtotal_before_discounts' => 0,
                    'discount_total' => 0,
                ]);

                foreach ($this->cart as $item) {
                    if (($item['item_type'] ?? OrderItem::TYPE_PRODUCT) === OrderItem::TYPE_COMBO) {
                        $combo = $combos->get((int) $item['combo_id']);
                        $unitPrice = (float) $combo->price;

                        OrderItem::create(OrderItem::creationAttributes([
                            'order_id' => $order->id,
                            'combo_id' => $combo->id,
                            'item_type' => OrderItem::TYPE_COMBO,
                            'item_name' => $combo->name,
                            'quantity' => $item['quantity'],
                            'unit_price' => $unitPrice,
                            'subtotal' => round($unitPrice * $item['quantity'], 2),
                            'notes' => $item['notes'] ?? null,
                        ]));

                        continue;
                    }

                    $product = $products->get((int) $item['product_id']);
                    $unitPrice = (float) $product->price;

                    OrderItem::create(OrderItem::creationAttributes([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'item_type' => OrderItem::TYPE_PRODUCT,
                        'item_name' => $product->name,
                        'quantity' => $item['quantity'],
                        'unit_price' => $unitPrice,
                        'subtotal' => round($unitPrice * $item['quantity'], 2),
                        'notes' => $item['notes'] ?? null,
                    ]));
                }

                if ($manualDiscount) {
                    $order->allDiscounts()->create($manualDiscount);
                }

                $pricing->syncOrderTotals($order->fresh(['restaurant', 'items.product', 'items.combo', 'allDiscounts.orderPromotion']));

                $inventory->decrementTrackedStock($products, $requestedQuantities);

                // marcar mesa ocupada
                $table->markAsOccupied();

                event(new RestaurantOrdersUpdated((int) $restaurant->id, (int) $order->id, 'created'));

                // emitir evento para actualizar panel de órdenes
                $this->dispatch('order-created');

                // limpiar carrito
                $this->cart = [];
                $this->selectedTable = null;
                $this->removeManualDiscount();
            });

            $this->loadProducts();
            $this->loadCombos();

            $this->dispatch('notify', type: 'success', message: 'Orden creada correctamente.');
            session()->flash('success', 'Orden creada correctamente');
        } catch (DomainException $e) {
            $this->addError('selectedTable', $e->getMessage());
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'Mesa no encontrada.') {
                $this->addError('selectedTable', $e->getMessage());
                $this->dispatch('notify', type: 'error', message: $e->getMessage());

                return;
            }

            $this->addError('cart', $e->getMessage());
            $this->loadProducts();
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (\Exception $e) {
            report($e);
            $this->addError('cart', 'Error al crear la orden.');
            $this->dispatch('notify', type: 'error', message: 'Error al crear la orden.');
        }
    }

    public function render()
    {
        $this->syncRestaurantContext();

        return view('livewire.waiter-panel');
    }

    private function syncRestaurantContext(bool $force = false): void
    {
        $restaurantId = Auth::user()?->restaurant?->id;

        if (! $force && $this->activeRestaurantId === $restaurantId) {
            return;
        }

        $this->activeRestaurantId = $restaurantId;
        $this->selectedTable = null;
        $this->cart = [];
        $this->removeManualDiscount();
        $this->loadTables();
        $this->loadProducts();
        $this->loadCombos();
    }

    protected function manualDiscountPayload(): ?array
    {
        if (! $this->hasManualDiscount) {
            return null;
        }

        return [
            'name' => $this->manualDiscountName,
            'type' => $this->manualDiscountType,
            'value' => $this->manualDiscountValue,
            'reason' => $this->manualDiscountReason,
        ];
    }
}
