<?php

namespace App\Http\Controllers;

use App\Events\RestaurantOrdersUpdated;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'No hay un restaurante asociado a tu cuenta.');
        }

        return view('payments.index');
    }

    public function collect(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:'.implode(',', array_keys(Order::PAYMENT_METHODS))],
        ]);

        $restaurant = $request->user()->restaurant;

        if (! $restaurant || $order->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        try {
            DB::transaction(function () use ($order, $validated, $request): void {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($message = $lockedOrder->paymentCollectionErrorMessage()) {
                    throw new \DomainException($message);
                }

                $lockedOrder->markAsPaid($request->user()->id, $validated['payment_method']);
            });
        } catch (\DomainException $e) {
            $isAlreadyPaid = $order->fresh()->status === 'paid';

            return redirect()
                ->route('payments.index')
                ->with($isAlreadyPaid ? 'success' : 'error', $e->getMessage());
        }

        event(new RestaurantOrdersUpdated((int) $order->restaurant_id, (int) $order->id, 'paid'));

        return redirect()
            ->route('payments.index')
            ->with('success', 'Cuenta cerrada y lista para imprimir la boleta.');
    }

    public function receipt(Request $request, Order $order): View|RedirectResponse
    {
        $restaurant = $request->user()->restaurant;

        if (! $restaurant || $order->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        if ($order->status !== 'paid') {
            return redirect()
                ->route('payments.index')
                ->with('error', 'Primero marca la orden como pagada para imprimir la boleta.');
        }

        $order->load([
            'restaurant:id,name,slug,whatsapp_number,logo',
            'table:id,number',
            OrderItem::relationSelect(['id', 'order_id', 'product_id', 'combo_id', 'item_name', 'quantity', 'unit_price', 'subtotal', 'notes']),
            'items.product:id,name',
            'items.combo:id,name',
            'collectedBy:id,name',
            'discounts:id,order_id,name,type,value,amount,reason,applied_by_user_id',
            'discounts.appliedBy:id,name',
        ]);

        return view('payments.receipt', compact('order'));
    }
}