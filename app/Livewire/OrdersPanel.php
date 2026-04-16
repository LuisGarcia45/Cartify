<?php

namespace App\Livewire;

use App\Events\RestaurantOrdersUpdated;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderEditingService;
use App\Services\ProductInventoryService;
use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;


class OrdersPanel extends Component
{
    public string $surface = 'orders';
    public ?int $activeRestaurantId = null;
    public $statusFilter = null;
    public $orders;
    public $stats;
    public $confirmCancelOrderId = null;
    public $editingOrderId = null;
    public $editingOrderNumber = null;
    public $editorNotes = '';
    public $editorSearch = '';
    public $editorProducts = [];
    public $editorCombos = [];
    public $editableItems = [];

    public function getCanEditOrdersProperty(): bool
    {
        return (bool) $this->currentUser()?->hasRestaurantRole([
            \App\Models\RestaurantStaffAssignment::ROLE_OWNER,
            \App\Models\RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
    }

    public function getCanCancelOrdersProperty(): bool
    {
        return (bool) $this->currentUser()?->hasRestaurantRole([
            \App\Models\RestaurantStaffAssignment::ROLE_OWNER,
            \App\Models\RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
    }

    public function getCanProgressOrdersProperty(): bool
    {
        return (bool) $this->currentUser()?->hasRestaurantRole([
            \App\Models\RestaurantStaffAssignment::ROLE_OWNER,
            \App\Models\RestaurantStaffAssignment::ROLE_MANAGER,
            \App\Models\RestaurantStaffAssignment::ROLE_KITCHEN,
        ]);
    }

    public function mount(?string $status = null, string $surface = 'orders')
    {
        $this->statusFilter = $status ?? request()->get('status');
        $this->surface = $surface;
        $this->loadOrders();
    }

    public function getIsKitchenSurfaceProperty(): bool
    {
        return $this->surface === 'kitchen';
    }

    public function getBackToListRouteProperty(): string
    {
        return $this->isKitchenSurface ? route('kitchen.index') : route('orders.index');
    }

    public function loadOrders()
    {
        $restaurant = $this->currentUser()?->restaurant;
        $this->activeRestaurantId = $restaurant?->id;

        if (! $restaurant) {
            $this->orders = collect();
            $this->stats = [
                'total_orders' => 0,
                'total_revenue' => 0.0,
                'pending_count' => 0,
                'active_count' => 0,
            ];

            return;
        }

        [$todayStartUtc, $todayEndUtc] = Order::localDayBoundsUtc();
        
        $query = $restaurant->orders()
            ->select(['id', 'restaurant_id', 'table_id', 'order_number', 'status', 'total', 'created_at'])
            ->with([
                'table:id,number',
                OrderItem::relationSelect(['id', 'order_id', 'product_id', 'combo_id', 'item_name', 'quantity']),
                'items.product:id,name',
                'items.combo:id,name',
            ])
            ->orderBy('created_at', 'desc');

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        } else {
            // Por defecto, mostrar solo órdenes activas
            $query->active();
        }

        $this->orders = $query->get();

        $stats = $restaurant->orders()
            ->selectRaw(
                'SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as total_orders, '
                . 'COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? AND status = ? THEN total ELSE 0 END), 0) as total_revenue, '
                . 'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending_count, '
                . 'SUM(CASE WHEN status IN (?, ?, ?, ?, ?) THEN 1 ELSE 0 END) as active_count',
                [
                    $todayStartUtc,
                    $todayEndUtc,
                    $todayStartUtc,
                    $todayEndUtc,
                    'paid',
                    'pending',
                    ...Order::ACTIVE_STATUSES,
                ]
            )
            ->first();

        $this->stats = [
            'total_orders' => (int) ($stats->total_orders ?? 0),
            'total_revenue' => (float) ($stats->total_revenue ?? 0),
            'pending_count' => (int) ($stats->pending_count ?? 0),
            'active_count' => (int) ($stats->active_count ?? 0),
        ];
    }

    public function setFilter($status)
    {
        $this->syncRestaurantContext();
        $this->statusFilter = $status;
        $this->confirmCancelOrderId = null;
        $this->loadOrders();
    }

    public function requestCancel(int $orderId): void
    {
        if (! $this->canCancelOrders) {
            return;
        }

        $this->syncRestaurantContext();
        $this->confirmCancelOrderId = $this->confirmCancelOrderId === $orderId ? null : $orderId;
    }

    public function openEditor(int $orderId): void
    {
        if (! $this->canEditOrders) {
            return;
        }

        $this->syncRestaurantContext();

        $order = $this->restaurantOrder($orderId);

        if (! $order || ! $order->isEditable()) {
            $this->dispatch('notify', type: 'error', message: 'Solo se pueden editar pedidos pendientes, confirmados o en preparación.');
            return;
        }

        $order->load([
            OrderItem::relationSelect(['id', 'order_id', 'product_id', 'combo_id', 'item_name', 'quantity', 'unit_price', 'subtotal', 'notes']),
            'items.product:id,name',
            'items.combo:id,name',
        ]);

        $this->resetErrorBag();
        $this->editingOrderId = $order->id;
        $this->editingOrderNumber = $order->order_number;
        $this->editorNotes = $order->notes ?? '';
        $this->editorSearch = '';
        $this->editableItems = $order->items
            ->map(fn ($item) => [
                'line_key' => 'existing-'.$item->id,
                'order_item_id' => $item->id,
                'item_type' => $item->combo_id ? 'combo' : 'product',
                'product_id' => $item->product_id,
                'combo_id' => $item->combo_id,
                'name' => $item->display_name,
                'unit_price' => (float) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'notes' => $item->notes ?? '',
            ])
            ->values()
            ->all();

        $this->loadEditorCatalog();
    }

    public function closeEditor(): void
    {
        $this->resetErrorBag();
        $this->editingOrderId = null;
        $this->editingOrderNumber = null;
        $this->editorNotes = '';
        $this->editorSearch = '';
        $this->editorProducts = [];
        $this->editorCombos = [];
        $this->editableItems = [];
    }

    public function updatedEditorSearch(): void
    {
        $this->syncRestaurantContext();
        $this->loadEditorCatalog();
    }

    public function addProductToEditor(int $productId): void
    {
        if (! $this->editingOrderId) {
            return;
        }

        $restaurant = Auth::user()->restaurant;
        $inventory = app(ProductInventoryService::class);
        $product = $inventory->restaurantProduct($restaurant, $productId);
        $message = $inventory->availabilityMessage($product, 1);

        if ($message) {
            $this->addError('editor', $message);
            $this->dispatch('notify', type: 'error', message: $message);
            return;
        }

        $index = collect($this->editableItems)
            ->search(fn (array $item) => ($item['item_type'] ?? OrderItem::TYPE_PRODUCT) === OrderItem::TYPE_PRODUCT && (int) $item['product_id'] === $productId && ($item['notes'] ?? '') === '');

        if ($index !== false) {
            $this->editableItems[$index]['quantity'] = (int) $this->editableItems[$index]['quantity'] + 1;
            return;
        }

        $this->editableItems[] = [
            'line_key' => 'new-'.Str::uuid(),
            'order_item_id' => null,
            'item_type' => OrderItem::TYPE_PRODUCT,
            'product_id' => $product->id,
            'combo_id' => null,
            'name' => $product->name,
            'unit_price' => (float) $product->price,
            'quantity' => 1,
            'notes' => '',
        ];
    }

    public function addComboToEditor(int $comboId): void
    {
        if (! $this->editingOrderId) {
            return;
        }

        $restaurant = Auth::user()->restaurant;
        $inventory = app(ProductInventoryService::class);
        $combo = $inventory->restaurantCombo($restaurant, $comboId);
        $message = $inventory->comboAvailabilityMessage($combo, 1);

        if ($message) {
            $this->addError('editor', $message);
            $this->dispatch('notify', type: 'error', message: $message);
            return;
        }

        $index = collect($this->editableItems)
            ->search(fn (array $item) => ($item['item_type'] ?? null) === OrderItem::TYPE_COMBO && (int) ($item['combo_id'] ?? 0) === $comboId && ($item['notes'] ?? '') === '');

        if ($index !== false) {
            $this->editableItems[$index]['quantity'] = (int) $this->editableItems[$index]['quantity'] + 1;
            return;
        }

        $this->editableItems[] = [
            'line_key' => 'new-'.Str::uuid(),
            'order_item_id' => null,
            'item_type' => OrderItem::TYPE_COMBO,
            'product_id' => null,
            'combo_id' => $combo->id,
            'name' => $combo->name,
            'unit_price' => (float) $combo->price,
            'quantity' => 1,
            'notes' => '',
        ];
    }

    public function removeEditableItem(int $index): void
    {
        if (! isset($this->editableItems[$index])) {
            return;
        }

        unset($this->editableItems[$index]);
        $this->editableItems = array_values($this->editableItems);
    }

    public function updateEditableItemQuantity(int $index, $quantity): void
    {
        if (! isset($this->editableItems[$index])) {
            return;
        }

        $this->editableItems[$index]['quantity'] = max(0, (int) $quantity);
        $this->editableItems = array_values($this->editableItems);
    }

    public function getEditorTotalProperty(): float
    {
        return (float) collect($this->editableItems)->sum(fn (array $item) => ((float) $item['unit_price']) * ((int) $item['quantity']));
    }

    public function saveOrderChanges(): void
    {
        if (! $this->canEditOrders) {
            return;
        }

        $this->syncRestaurantContext();

        if (! $this->editingOrderId) {
            return;
        }

        $this->resetErrorBag();

        $order = $this->restaurantOrder($this->editingOrderId);

        if (! $order) {
            $this->closeEditor();
            return;
        }

        try {
            app(OrderEditingService::class)->updateOrder($order, $this->editableItems, $this->editorNotes, (int) Auth::id());
            event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, 'edited'));

            $this->closeEditor();
            $this->loadOrders();
            $this->dispatch('notify', type: 'success', message: 'Pedido actualizado correctamente.');
            session()->flash('success', 'Pedido actualizado correctamente.');
        } catch (\RuntimeException $e) {
            $this->addError('editor', $e->getMessage());
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
            $this->loadEditorCatalog();
        }
    }

    public function cancelOrder(int $orderId): void
    {
        if (! $this->canCancelOrders) {
            return;
        }

        $this->syncRestaurantContext();

        $order = $this->restaurantOrder($orderId);

        if (! $order) {
            return;
        }

        try {
            $order->safeTransitionTo('cancelled', (int) Auth::id());
        } catch (\DomainException $exception) {
            $this->confirmCancelOrderId = null;
            session()->flash('error', $exception->getMessage());

            return;
        }

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, 'cancelled'));

        $this->confirmCancelOrderId = null;
        $this->loadOrders();
        session()->flash('success', 'Orden cancelada');
    }

    public function updateStatus($orderId, $newStatus)
    {
        if (! $this->canProgressOrders) {
            return;
        }

        $this->syncRestaurantContext();

        $order = $this->restaurantOrder($orderId);
        
        if (! $order) {
            return;
        }

        try {
            $order->safeTransitionTo((string) $newStatus, (int) Auth::id());
        } catch (\DomainException | \InvalidArgumentException $exception) {
            session()->flash('error', $exception->getMessage());

            return;
        }

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, (string) $newStatus));

        $this->confirmCancelOrderId = null;
        $this->loadOrders();
        session()->flash('success', 'Estado actualizado');
    }

    #[On('order-created')]
    public function refreshOrders(?array $payload = null)
    {
        $this->syncRestaurantContext(true);
        $this->loadOrders();

        if (($payload['action'] ?? null) === 'created') {
            $this->dispatch('new-order-received');
        }

        if ($this->confirmCancelOrderId && ! $this->orders->contains('id', $this->confirmCancelOrderId)) {
            $this->confirmCancelOrderId = null;
        }

        if ($this->editingOrderId && ! $this->orders->contains('id', $this->editingOrderId)) {
            $this->closeEditor();
        }
    }

    private function loadEditorCatalog(): void
    {
        if (! $this->editingOrderId) {
            $this->editorProducts = [];
            $this->editorCombos = [];
            return;
        }

        $restaurant = Auth::user()?->restaurant;

        if (! $restaurant) {
            $this->editorProducts = [];
            $this->editorCombos = [];

            return;
        }

        $searchPattern = $this->normalizedSearchPattern($this->editorSearch);

        $this->editorProducts = $restaurant->products()
            ->select('products.*')
            ->when($searchPattern !== null, function ($query) use ($searchPattern) {
                $query->whereRaw('LOWER(products.name) LIKE ?', [$searchPattern]);
            })
            ->orderBy('products.name')
            ->limit(10)
            ->get();

        $this->editorCombos = $restaurant->combos()
            ->with(['comboItems.product'])
            ->when($searchPattern !== null, function ($query) use ($searchPattern) {
                $query->where(function ($builder) use ($searchPattern) {
                    $builder
                        ->whereRaw('LOWER(combos.name) LIKE ?', [$searchPattern])
                        ->orWhereRaw('LOWER(combos.description) LIKE ?', [$searchPattern]);
                });
            })
            ->orderBy('combos.name')
            ->limit(10)
            ->get()
            ->filter(fn ($combo) => $combo->comboItems->isNotEmpty())
            ->values();
    }

    private function normalizedSearchPattern(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return '%'.mb_strtolower($value, 'UTF-8').'%';
    }

    private function restaurantOrder(int $orderId): ?Order
    {
        return Order::query()
            ->where('id', $orderId)
            ->where('restaurant_id', Auth::user()?->restaurant?->id)
            ->first();
    }

    private function syncRestaurantContext(bool $force = false): void
    {
        $restaurantId = $this->currentUser()?->restaurant?->id;

        if (! $force && $this->activeRestaurantId === $restaurantId) {
            return;
        }

        if ($this->activeRestaurantId !== null && $this->activeRestaurantId !== $restaurantId) {
            $this->dispatch('notify', type: 'warning', message: 'La sucursal activa cambió. Se recargó la vista con la nueva sucursal.');
        }

        $this->activeRestaurantId     = $restaurantId;
        $this->editingOrderId         = null;
        $this->editingOrderNumber     = null;
        $this->editorNotes            = '';
        $this->editorSearch           = '';
        $this->editorProducts         = [];
        $this->editorCombos           = [];
        $this->editableItems          = [];
        $this->confirmCancelOrderId   = null;
        $this->loadOrders();
    }

    public function render()
    {
        $this->syncRestaurantContext();

        return view('livewire.orders-panel');
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}