<?php

namespace App\Livewire;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Order;
use App\Models\OrderDiscount;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\OrderPricingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PaymentsPanel extends Component
{
    public ?int $activeRestaurantId = null;
    public $payableOrders;
    public $paidTodayOrders;
    public $stats = [];
    public array $paymentMethods = [];
    public array $selectedPaymentMethods = [];
    public array $discountNames = [];
    public array $discountTypes = [];
    public array $discountValues = [];
    public array $discountReasons = [];
    public array $revocationReasons = [];
    public ?int $lastCollectedOrderId = null;

    public function mount(): void
    {
        $this->paymentMethods = Order::PAYMENT_METHODS;
        $this->loadPayments();
    }

    public function refreshPanel(): void
    {
        $this->syncRestaurantContext(true);
    }

    public function getCanManageDiscountsProperty(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();
        $restaurant = $user?->restaurant;

        if (! $user || ! $restaurant) {
            return false;
        }

        $ownerMeetsPlan = $restaurant->user->meetsAccessLevel(User::ACCESS_LEVEL_PROFESSIONAL);

        $hasRole = $user->hasRestaurantRole([
            \App\Models\RestaurantStaffAssignment::ROLE_OWNER,
            \App\Models\RestaurantStaffAssignment::ROLE_MANAGER,
        ], $restaurant);

        return $ownerMeetsPlan && $hasRole;
    }

    public function applyDiscount(int $orderId): void
    {
        $this->syncRestaurantContext();
        $this->resetErrorBag();

        if (! $this->canManageDiscounts) {
            $this->dispatch('notify', type: 'error', message: 'Tu plan actual no permite ajustar descuentos desde caja.');
            return;
        }

        $validated = $this->validate([
            'discountNames.'.$orderId => ['nullable', 'string', 'max:120'],
            'discountTypes.'.$orderId => ['required', 'in:'.implode(',', OrderDiscount::TYPES)],
            'discountValues.'.$orderId => ['required', 'numeric', 'min:0.01'],
            'discountReasons.'.$orderId => ['required', 'string', 'max:500'],
        ]);

        $order = $this->restaurantOrder($orderId);

        if (! $order || $order->status !== 'delivered') {
            $this->dispatch('notify', type: 'error', message: 'Solo puedes ajustar descuentos en órdenes entregadas pendientes de cobro.');
            return;
        }

        app(OrderPricingService::class)->applyManualDiscount($order, [
            'name' => $validated['discountNames'][$orderId] ?? 'Descuento en caja',
            'type' => $validated['discountTypes'][$orderId],
            'value' => $validated['discountValues'][$orderId],
            'reason' => $validated['discountReasons'][$orderId],
        ], (int) Auth::id());

        $this->discountNames[$orderId] = 'Descuento en caja';
        $this->discountTypes[$orderId] = OrderDiscount::TYPE_FIXED;
        $this->discountValues[$orderId] = '';
        $this->discountReasons[$orderId] = '';

        $this->loadPayments();
        $this->dispatch('notify', type: 'success', message: 'Descuento aplicado en caja.');
    }

    public function revokeDiscount(int $orderId, int $discountId): void
    {
        $this->syncRestaurantContext();
        $this->resetErrorBag();

        if (! $this->canManageDiscounts) {
            $this->dispatch('notify', type: 'error', message: 'Tu plan actual no permite ajustar descuentos desde caja.');
            return;
        }

        $validated = $this->validate([
            'revocationReasons.'.$discountId => ['required', 'string', 'max:500'],
        ]);

        $order = $this->restaurantOrder($orderId);

        if (! $order || $order->status !== 'delivered') {
            $this->dispatch('notify', type: 'error', message: 'Solo puedes revocar descuentos en órdenes entregadas pendientes de cobro.');
            return;
        }

        $discount = $order->allDiscounts()->whereKey($discountId)->first();

        if (! $discount) {
            $this->dispatch('notify', type: 'error', message: 'No se encontró el descuento seleccionado.');
            return;
        }

        app(OrderPricingService::class)->revokeDiscount($order, $discount, $validated['revocationReasons'][$discountId], (int) Auth::id());

        $this->revocationReasons[$discountId] = '';
        $this->loadPayments();
        $this->dispatch('notify', type: 'success', message: 'Descuento revocado en caja.');
    }

    public function collectPayment(int $orderId): void
    {
        $this->syncRestaurantContext();
        $this->resetErrorBag();

        $validated = $this->validate([
            'selectedPaymentMethods.'.$orderId => ['required', 'in:'.implode(',', array_keys(Order::PAYMENT_METHODS))],
        ]);

        $restaurant = Auth::user()?->restaurant;
        $initialOrder = Order::query()
            ->whereKey($orderId)
            ->where('restaurant_id', $restaurant?->id)
            ->first();

        if (! $initialOrder) {
            abort(403);
        }

        $paymentMethod = $validated['selectedPaymentMethods'][$orderId];

        try {
            DB::transaction(function () use ($orderId, $restaurant, $paymentMethod): void {
                $order = Order::query()
                    ->whereKey($orderId)
                    ->where('restaurant_id', $restaurant?->id)
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    abort(403);
                }

                if ($message = $order->paymentCollectionErrorMessage()) {
                    throw new \DomainException($message);
                }

                $order->markAsPaid(Auth::id(), $paymentMethod);
            });
        } catch (\DomainException $e) {
            $fresh = $initialOrder->fresh();
            $alreadyPaid = $fresh && $fresh->status === 'paid';

            $this->lastCollectedOrderId = $orderId;
            if (! $alreadyPaid) {
                $this->addError('selectedPaymentMethods.'.$orderId, $e->getMessage());
            }

            $this->loadPayments();
            $this->dispatch('notify', type: $alreadyPaid ? 'success' : 'error', message: $e->getMessage());

            return;
        }

        event(new RestaurantOrdersUpdated((int) $initialOrder->restaurant_id, $orderId, 'paid'));

        $this->lastCollectedOrderId = $orderId;
        $this->loadPayments();
        $this->dispatch('notify', type: 'success', message: 'Cuenta cerrada y boleta lista para imprimir.');
    }

    public function loadPayments(): void
    {
        $restaurant = Auth::user()?->restaurant;
        $this->activeRestaurantId = $restaurant?->id;

        if (! $restaurant) {
            $this->payableOrders = collect();
            $this->paidTodayOrders = collect();
            $this->stats = [
                'pending_count' => 0,
                'pending_total' => 0.0,
                'paid_today_count' => 0,
                'paid_today_total' => 0.0,
            ];
            $this->selectedPaymentMethods = [];

            return;
        }

        $this->payableOrders = $restaurant->orders()
            ->select(['id', 'restaurant_id', 'table_id', 'order_number', 'status', 'subtotal_before_discounts', 'discount_total', 'total', 'notes', 'created_at'])
            ->with([
                'table:id,number',
                OrderItem::relationSelect(['id', 'order_id', 'product_id', 'combo_id', 'item_name', 'quantity', 'subtotal']),
                'items.product:id,name',
                'items.combo:id,name',
                'discounts:id,order_id,order_promotion_id,name,type,value,amount,reason,is_automatic',
            ])
            ->where('status', 'delivered')
            ->orderBy('created_at')
            ->get();

        $existingSelections = $this->selectedPaymentMethods;
        $existingDiscountNames = $this->discountNames;
        $existingDiscountTypes = $this->discountTypes;
        $existingDiscountValues = $this->discountValues;
        $existingDiscountReasons = $this->discountReasons;
        $this->selectedPaymentMethods = $this->payableOrders
            ->mapWithKeys(fn (Order $order) => [
                $order->id => $existingSelections[$order->id] ?? '',
            ])
            ->all();
        $this->discountNames = $this->payableOrders->mapWithKeys(fn (Order $order) => [$order->id => $existingDiscountNames[$order->id] ?? 'Descuento en caja'])->all();
        $this->discountTypes = $this->payableOrders->mapWithKeys(fn (Order $order) => [$order->id => $existingDiscountTypes[$order->id] ?? OrderDiscount::TYPE_FIXED])->all();
        $this->discountValues = $this->payableOrders->mapWithKeys(fn (Order $order) => [$order->id => $existingDiscountValues[$order->id] ?? ''])->all();
        $this->discountReasons = $this->payableOrders->mapWithKeys(fn (Order $order) => [$order->id => $existingDiscountReasons[$order->id] ?? ''])->all();

        $paidTodayQuery = $restaurant->orders()
            ->select(['id', 'restaurant_id', 'table_id', 'order_number', 'status', 'subtotal_before_discounts', 'discount_total', 'total', 'paid_at', 'created_at', 'payment_method', 'collected_by_user_id'])
            ->with([
                'table:id,number',
                OrderItem::relationSelect(['id', 'order_id', 'product_id', 'combo_id', 'item_name', 'quantity']),
                'items.product:id,name',
                'items.combo:id,name',
                'collectedBy:id,name',
                'actionLogs.user:id,name',
                'discounts:id,order_id,order_promotion_id,name,type,value,amount,reason,is_automatic',
            ])
            ->where('status', 'paid')
            ->onLocalDay('paid_at')
            ->orderByDesc('paid_at');

        $this->paidTodayOrders = (clone $paidTodayQuery)
            ->limit(10)
            ->get();

        $this->stats = [
            'pending_count' => $this->payableOrders->count(),
            'pending_total' => (float) $this->payableOrders->sum('total'),
            'paid_today_count' => (clone $paidTodayQuery)->count(),
            'paid_today_total' => (float) (clone $paidTodayQuery)->sum('total'),
        ];
    }

    protected function restaurantOrder(int $orderId): ?Order
    {
        $restaurant = Auth::user()?->restaurant;

        return Order::query()
            ->whereKey($orderId)
            ->where('restaurant_id', $restaurant?->id)
            ->first();
    }

    private function syncRestaurantContext(bool $force = false): void
    {
        $restaurantId = Auth::user()?->restaurant?->id;

        if (! $force && $this->activeRestaurantId === $restaurantId) {
            return;
        }

        if ($this->activeRestaurantId !== null && $this->activeRestaurantId !== $restaurantId) {
            $this->dispatch('notify', type: 'warning', message: 'La sucursal activa cambió. Se recargó la vista con la nueva sucursal.');
        }

        $this->activeRestaurantId = $restaurantId;
        $this->loadPayments();
    }

    public function render()
    {
        $this->syncRestaurantContext();

        return view('livewire.payments-panel');
    }
}