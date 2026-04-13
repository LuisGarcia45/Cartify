<?php

namespace App\Livewire;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class OrderDetail extends Component
{
    public string $surface = 'orders';
    public ?int $activeRestaurantId = null;
    public int $orderId;
    public Order $order;

    public function getCanCancelOrderProperty(): bool
    {
        return (bool) $this->currentUser()?->hasRestaurantRole([
            \App\Models\RestaurantStaffAssignment::ROLE_OWNER,
            \App\Models\RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
    }

    public function getCanUpdateStatusProperty(): bool
    {
        return (bool) $this->currentUser()?->hasRestaurantRole([
            \App\Models\RestaurantStaffAssignment::ROLE_OWNER,
            \App\Models\RestaurantStaffAssignment::ROLE_MANAGER,
            \App\Models\RestaurantStaffAssignment::ROLE_KITCHEN,
        ]);
    }

    public function mount(int $orderId, string $surface = 'orders'): void
    {
        $this->orderId = $orderId;
        $this->surface = $surface;
        $this->loadOrder();
    }

    public function getBackToListRouteProperty(): string
    {
        return $this->surface === 'kitchen' ? route('kitchen.index') : route('orders.index');
    }

    public function refreshOrder(): void
    {
        $this->syncRestaurantContext(true);
        $this->loadOrder();
    }

    public function updateStatus(string $newStatus): void
    {
        if (! $this->canUpdateStatus) {
            return;
        }

        $this->syncRestaurantContext();

        $order = $this->restaurantOrderModel();

        if (! $order) {
            abort(404);
        }

        if (! in_array($newStatus, ['confirmed', 'preparing', 'ready', 'delivered', 'paid'], true)) {
            return;
        }

        if ($newStatus === 'paid') {
            $this->dispatch('notify', type: 'error', message: 'Registra el cobro desde Cobros para exigir entrega y método de pago.');

            return;
        }

        try {
            $order->transitionTo($newStatus, (int) Auth::id());
        } catch (\DomainException | \InvalidArgumentException $exception) {
            $this->dispatch('notify', type: 'error', message: $exception->getMessage());

            return;
        }

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, $newStatus));

        $this->loadOrder();
        $this->dispatch('notify', type: 'success', message: 'Estado actualizado.');
    }

    public function cancelOrder(): void
    {
        if (! $this->canCancelOrder) {
            return;
        }

        $this->syncRestaurantContext();

        $order = $this->restaurantOrderModel();

        if (! $order) {
            abort(404);
        }

        try {
            $order->cancel((int) Auth::id());
        } catch (\DomainException $exception) {
            $this->dispatch('notify', type: 'error', message: $exception->getMessage());

            return;
        }

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, 'cancelled'));

        $this->loadOrder();
        $this->dispatch('notify', type: 'success', message: 'Orden cancelada.');
    }

    protected function loadOrder(): void
    {
        $this->activeRestaurantId = Auth::user()?->restaurant?->id;

        $order = $this->restaurantOrderQuery()
            ->with([
                'restaurant:id,name',
                'table:id,number',
                OrderItem::relationSelect(['id', 'order_id', 'product_id', 'combo_id', 'item_name', 'quantity', 'unit_price', 'subtotal', 'notes']),
                'items.product:id,name',
                'items.combo:id,name',
                'discounts:id,order_id,name,type,value,amount,reason,applied_by_user_id',
                'discounts.appliedBy:id,name',
                'actionLogs.user:id,name',
                'actionLogs.restaurant:id,name',
            ])
            ->first();

        abort_if(! $order, 404);

        $this->order = $order;
    }

    protected function restaurantOrderQuery()
    {
        $restaurantId = Auth::user()?->restaurant?->id;

        return Order::query()
            ->whereKey($this->orderId)
            ->where('restaurant_id', $restaurantId);
    }

    protected function restaurantOrderModel(): ?Order
    {
        return $this->restaurantOrderQuery()->first();
    }

    private function syncRestaurantContext(bool $force = false): void
    {
        $restaurantId = Auth::user()?->restaurant?->id;

        if (! $force && $this->activeRestaurantId === $restaurantId) {
            return;
        }

        $this->loadOrder();
    }

    public function render()
    {
        $this->syncRestaurantContext();

        return view('livewire.order-detail');
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}