<div
    x-data="{
        pendingAction: null,
        markLocalOrderUpdate(orderId, action) {
            window.markRestaurantOrdersRealtimeSuppression?.({ orderId, action });
        },
        requestOrderAction(orderId, action, methodName, title, message) {
            this.pendingAction = { orderId, action, methodName, title, message };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-order-detail-action' }));
        },
        confirmOrderAction() {
            if (!this.pendingAction) {
                return;
            }

            this.markLocalOrderUpdate(this.pendingAction.orderId, this.pendingAction.action);
            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-order-detail-action' }));

            if (this.pendingAction.methodName === 'cancelOrder') {
                $wire.cancelOrder();
            } else {
                $wire[this.pendingAction.methodName](this.pendingAction.action);
            }

            this.pendingAction = null;
        }
    }"
    x-on:restaurant-orders-updated.window="if ($event.detail.order_id === {{ $order->id }}) { $wire.refreshOrder() }"
    data-restaurant-orders-realtime
    data-restaurant-id="{{ auth()->user()->restaurant?->id }}"
    class="py-12"
>
    <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
        <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
            <div class="p-8">
                <div class="mb-6 flex items-start justify-between">
                    <div>
                        <h3 class="mb-2 text-2xl font-bold text-gray-900">{{ $order->order_number }}</h3>
                        <div class="space-y-1 text-sm text-gray-600">
                            @if($order->table)
                                <p><span class="font-medium">Mesa:</span> {{ $order->table->number }}</p>
                            @endif
                            <p><span class="font-medium">Hora:</span> {{ $order->created_at->format('d/m/Y H:i') }}</p>
                            <p><span class="font-medium">Hace:</span> {{ $order->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <x-order-status-badge :order="$order" class="rounded-lg px-4 py-2" />
                </div>

                <div class="mb-6">
                    <h4 class="mb-4 text-lg font-semibold text-gray-900">Productos</h4>
                    <div class="overflow-hidden rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Producto</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium uppercase text-gray-500">Cantidad</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Precio</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium uppercase text-gray-500">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($order->items as $item)
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900">{{ $item->display_name }}</div>
                                            @if($item->combo_id)
                                                <div class="mt-1 text-xs text-indigo-600">Combo del menú</div>
                                            @endif
                                            @if($item->notes)
                                                <div class="mt-1 text-xs italic text-gray-500">Nota: {{ $item->notes }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-center text-sm text-gray-900">{{ $item->quantity }}</td>
                                        <td class="px-6 py-4 text-right text-sm text-gray-900">S/ {{ number_format($item->unit_price, 2) }}</td>
                                        <td class="px-6 py-4 text-right text-sm font-medium text-gray-900">S/ {{ number_format($item->subtotal, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="3" class="px-6 py-3 text-right text-sm font-semibold text-gray-700">Subtotal:</td>
                                    <td class="px-6 py-3 text-right text-sm font-semibold text-gray-900">S/ {{ number_format($order->subtotal_before_discounts ?: $order->items->sum('subtotal'), 2) }}</td>
                                </tr>
                                @if($order->discount_total > 0)
                                    <tr>
                                        <td colspan="3" class="px-6 py-3 text-right text-sm font-semibold text-emerald-700">Descuento:</td>
                                        <td class="px-6 py-3 text-right text-sm font-semibold text-emerald-700">- S/ {{ number_format($order->discount_total, 2) }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-right text-sm font-semibold text-gray-900">Total:</td>
                                    <td class="px-6 py-4 text-right text-lg font-bold text-emerald-700">S/ {{ number_format($order->total, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if($order->discounts->isNotEmpty())
                    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                        <h4 class="mb-3 text-sm font-semibold text-emerald-900">Descuentos aplicados</h4>
                        <div class="space-y-3">
                            @foreach($order->discounts as $discount)
                                <div class="flex items-start justify-between gap-3 text-sm">
                                    <div>
                                        <p class="font-medium text-emerald-950">{{ $discount->name }}</p>
                                        <p class="mt-1 text-xs text-emerald-800">{{ $discount->type_label }} · valor {{ $discount->type === 'percentage' ? rtrim(rtrim(number_format($discount->value, 2), '0'), '.') . '%' : 'S/ ' . number_format($discount->value, 2) }}</p>
                                        @if($discount->reason)
                                            <p class="mt-1 text-xs text-emerald-700">Motivo: {{ $discount->reason }}</p>
                                        @endif
                                        @if($discount->appliedBy)
                                            <p class="mt-1 text-xs text-emerald-700">Aplicado por: {{ $discount->appliedBy->name }}</p>
                                        @endif
                                    </div>
                                    <span class="font-semibold text-emerald-700">- S/ {{ number_format($discount->amount, 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($order->notes)
                    <div class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                        <h4 class="mb-1 text-sm font-semibold text-yellow-900">Notas del pedido:</h4>
                        <p class="text-sm text-yellow-800">{{ $order->notes }}</p>
                    </div>
                @endif

                @if($order->actionLogs->isNotEmpty())
                    <div class="mb-6 rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.96),rgba(239,246,255,0.88))] p-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Auditoria operativa</p>
                                <h4 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Trazabilidad de la orden</h4>
                            </div>
                            <span class="rounded-full bg-[rgba(27,86,184,0.12)] px-3 py-1 text-xs font-semibold text-[color:var(--app-brand-deep)]">{{ $order->restaurant->name }}</span>
                        </div>

                        <div class="mt-4 space-y-3">
                            @foreach($order->actionLogs as $log)
                                <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/92 p-4">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="text-sm font-semibold text-[color:var(--app-ink)]">{{ $log->user?->name ?? 'Sistema' }}</p>
                                            <p class="mt-1 text-sm text-[color:var(--app-muted)]">{{ $log->description() }}</p>
                                            @if(data_get($log->meta, 'reason'))
                                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">Motivo: {{ data_get($log->meta, 'reason') }}</p>
                                            @endif
                                        </div>
                                        <div class="text-right text-xs text-[color:var(--app-muted)]">
                                            <p>{{ $log->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                                            <p class="mt-1">Sucursal: {{ $log->restaurant?->name ?? $order->restaurant->name }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-wrap gap-3 border-t border-gray-200 pt-6">
                    @if($this->canUpdateStatus && $order->status === 'pending')
                    <button type="button" x-on:click="requestOrderAction({{ $order->id }}, 'confirmed', 'updateStatus', 'Confirmar orden', 'La orden pasará al estado confirmada y continuará en el flujo de cocina.')" class="flex-1 rounded-lg bg-blue-600 px-4 py-3 font-medium text-white transition hover:bg-blue-700">
                                ✓ Confirmar Orden
                        </button>
                    @if($this->canCancelOrder)
                    <button type="button" x-on:click="requestOrderAction({{ $order->id }}, 'cancelled', 'cancelOrder', 'Cancelar orden', 'La orden se cancelará y, si no hay más órdenes activas, la mesa volverá a estar disponible.')" class="rounded-lg bg-red-100 px-4 py-3 font-medium text-red-700 transition hover:bg-red-200">
                                ❌ Cancelar
                        </button>
                    @endif
                    @elseif($this->canUpdateStatus && $order->status === 'confirmed')
                    <button type="button" x-on:click="requestOrderAction({{ $order->id }}, 'preparing', 'updateStatus', 'Iniciar preparación', 'La orden avanzará a preparación para reflejar el trabajo en cocina.')" class="flex-1 rounded-lg bg-yellow-600 px-4 py-3 font-medium text-white transition hover:bg-yellow-700">
                                🔥 Comenzar Preparación
                        </button>
                    @elseif($this->canUpdateStatus && $order->status === 'preparing')
                    <button type="button" x-on:click="requestOrderAction({{ $order->id }}, 'ready', 'updateStatus', 'Marcar como lista', 'La orden quedará lista para ser entregada al cliente.')" class="flex-1 rounded-lg bg-green-600 px-4 py-3 font-medium text-white transition hover:bg-green-700">
                                ✅ Marcar como Lista
                        </button>
                    @elseif($this->canUpdateStatus && $order->status === 'ready')
                    <button type="button" x-on:click="requestOrderAction({{ $order->id }}, 'delivered', 'updateStatus', 'Marcar como entregada', 'La orden pasará al estado entregada y aparecerá lista para cobro.')" class="flex-1 rounded-lg bg-purple-600 px-4 py-3 font-medium text-white transition hover:bg-purple-700">
                                🍽️ Marcar como Entregada
                        </button>
                    @elseif($order->status === 'delivered')
                        <div class="flex-1 rounded-lg bg-emerald-50 py-3 text-center font-medium text-emerald-700">
                            Lista para cobro desde caja
                        </div>
                    @elseif($order->status === 'paid')
                        <div class="flex-1 rounded-lg bg-gray-100 py-3 text-center font-medium text-gray-600">
                            Orden completada y pagada
                        </div>
                    @elseif($order->status === 'cancelled')
                        <div class="flex-1 rounded-lg bg-red-100 py-3 text-center font-medium text-red-600">
                            Orden cancelada
                        </div>
                    @endif

                    <a href="{{ $this->backToListRoute }}" class="rounded-lg bg-gray-100 px-4 py-3 font-medium text-gray-700 transition hover:bg-gray-200">
                        ← Volver a {{ $this->surface === 'kitchen' ? 'Cocina' : 'Órdenes' }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <x-modal name="confirm-order-detail-action" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="pendingAction = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(27,86,184,0.12)] text-[color:var(--app-brand-deep)]">
                    <iconify-icon icon="mdi:clipboard-text-clock-outline" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-brand)]">Confirmación</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]" x-text="pendingAction?.title ?? 'Confirmar acción'"></h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]" x-text="pendingAction?.message ?? ''"></p>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    x-on:click="pendingAction = null; window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-order-detail-action' }))"
                    class="app-muted-btn justify-center px-5 py-3 text-sm font-medium"
                >
                    Volver
                </button>
                <button
                    type="button"
                    x-on:click="confirmOrderAction()"
                    class="rounded-2xl bg-[linear-gradient(135deg,#2467d0,#0f3268)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105"
                >
                    Confirmar
                </button>
            </div>
        </div>
    </x-modal>
</div>