<div
    x-data="{
        markLocalOrderUpdate(orderId, action) {
            window.markRestaurantOrdersRealtimeSuppression?.({ orderId, action });
        }
    }"
    x-on:restaurant-orders-updated.window="$wire.refreshPanel()"
    class="system-page"
    data-payments-page
    data-restaurant-orders-realtime
    data-restaurant-id="{{ auth()->user()->restaurant?->id }}"
>
    @if($lastCollectedOrderId)
        <div class="mb-4 rounded-[24px] border border-[rgba(22,163,74,0.18)] bg-[linear-gradient(135deg,rgba(240,253,244,0.96),rgba(220,252,231,0.9))] px-5 py-4 text-sm text-emerald-900 shadow-[0_16px_36px_rgba(22,163,74,0.08)]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">Cobro registrado</p>
                    <p class="mt-1 font-medium">La cuenta se cerró sin recargar la página y la boleta ya está disponible.</p>
                </div>
                <a href="{{ route('payments.receipt', ['order' => $lastCollectedOrderId]) }}" class="app-primary-btn gap-2 text-sm">
                    <iconify-icon icon="mdi:printer-outline" class="text-lg"></iconify-icon>
                    Abrir boleta
                </a>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="app-stat-card rounded-[28px] p-6">
            <div class="app-stat-head">
                <div class="text-sm text-[color:var(--app-muted)]">Mesas por cobrar</div>
                <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:cash-clock"></iconify-icon></span>
            </div>
            <div class="text-3xl font-semibold text-[color:var(--app-ink)]">{{ $stats['pending_count'] }}</div>
            <div class="mt-1 text-xs text-[color:var(--app-muted)]">Órdenes entregadas pendientes</div>
        </div>

        <div class="app-stat-card rounded-[28px] p-6">
            <div class="app-stat-head">
                <div class="text-sm text-[color:var(--app-muted)]">Monto pendiente</div>
                <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:cash-multiple"></iconify-icon></span>
            </div>
            <div class="text-3xl font-semibold text-[color:var(--app-ink)]">S/ {{ number_format($stats['pending_total'], 2) }}</div>
            <div class="mt-1 text-xs text-[color:var(--app-muted)]">Total por cerrar en caja</div>
        </div>

        <div class="app-stat-card rounded-[28px] p-6">
            <div class="app-stat-head">
                <div class="text-sm text-[color:var(--app-muted)]">Cobradas hoy</div>
                <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:cash-check"></iconify-icon></span>
            </div>
            <div class="text-3xl font-semibold text-[color:var(--app-success)]">{{ $stats['paid_today_count'] }}</div>
            <div class="mt-1 text-xs text-[color:var(--app-muted)]">Órdenes ya cerradas</div>
        </div>

        <div class="app-shell-panel-soft overflow-hidden rounded-[28px] border-2 p-6">
            <div class="app-stat-head">
                <div class="text-sm text-[color:var(--app-brand)]">Ingresos hoy</div>
                <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:calendar-check-outline"></iconify-icon></span>
            </div>
            <div class="text-3xl font-semibold text-[color:var(--app-brand-deep)]">S/ {{ number_format($stats['paid_today_total'], 2) }}</div>
            <div class="mt-1 text-xs text-[color:var(--app-brand)]">Cobrado durante la jornada</div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
        <section class="system-panel overflow-hidden">
            <div class="system-panel-head">
                <p class="system-kicker">Pendientes</p>
                <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">Cuentas por cobrar</h3>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Cada tarjeta representa una mesa lista para cerrar en caja.</p>
            </div>
            <div class="system-panel-body">
                @if($payableOrders->isNotEmpty())
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach($payableOrders as $order)
                            <article class="rounded-[24px] border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(238,245,255,0.94))] p-5 shadow-[0_14px_30px_rgba(15,50,104,0.08)]">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">{{ $order->table?->number ? 'Mesa '.$order->table->number : 'Sin mesa' }}</p>
                                        <h4 class="mt-2 text-lg font-semibold text-[color:var(--app-ink)]">{{ $order->order_number }}</h4>
                                        <p class="mt-1 text-sm text-[color:var(--app-muted)]">Pedido {{ $order->created_at->timezone(config('app.timezone'))->format('d/m H:i') }}</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Entregada {{ $order->created_at->diffForHumans() }}</p>
                                    </div>
                                    <span class="app-badge app-badge-brand">Lista para cobrar</span>
                                </div>

                                <div class="mt-4 rounded-2xl border border-[color:var(--app-stroke)] bg-white/88 p-4">
                                    <div class="space-y-2 text-sm">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-[color:var(--app-muted)]">Subtotal</span>
                                            <span>S/ {{ number_format($order->subtotal_before_discounts ?: $order->items->sum('subtotal'), 2) }}</span>
                                        </div>
                                        @if($order->discount_total > 0)
                                            <div class="flex items-center justify-between gap-3 text-[color:var(--app-success)]">
                                                <span>Descuento</span>
                                                <span>- S/ {{ number_format($order->discount_total, 2) }}</span>
                                            </div>
                                        @endif
                                        <div class="flex items-center justify-between gap-3 border-t border-[color:var(--app-stroke)] pt-2">
                                            <span class="text-[color:var(--app-muted)]">Total de la cuenta</span>
                                            <span class="text-xl font-semibold text-[color:var(--app-success)]">S/ {{ number_format($order->total, 2) }}</span>
                                        </div>
                                    </div>
                                    <div class="mt-3 text-xs text-[color:var(--app-muted)]">{{ $order->items->sum('quantity') }} items registrados</div>
                                </div>

                                @if($order->discounts->isNotEmpty())
                                    <div class="mt-4 rounded-2xl border border-[rgba(35,132,95,0.18)] bg-[rgba(240,253,244,0.9)] p-4">
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-success)]">Descuentos aplicados</p>
                                        <div class="mt-3 space-y-2">
                                            @foreach($order->discounts as $discount)
                                                <div class="flex items-start justify-between gap-3 text-sm">
                                                    <div>
                                                        <p class="font-medium text-[color:var(--app-ink)]">{{ $discount->name }}</p>
                                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">{{ $discount->is_automatic ? 'Automático' : 'Manual' }}@if($discount->reason) · {{ $discount->reason }}@endif</p>
                                                        @if($discount->order_promotion_id)
                                                            <p class="mt-1 text-[11px] text-emerald-700/80">Regla vinculada al módulo de promociones</p>
                                                        @endif
                                                    </div>
                                                    <div class="text-right">
                                                        <span class="font-semibold text-[color:var(--app-success)]">- S/ {{ number_format($discount->amount, 2) }}</span>
                                                        @if($this->canManageDiscounts)
                                                            <div class="mt-2 space-y-2">
                                                                <textarea wire:model="revocationReasons.{{ $discount->id }}" rows="2" class="app-input w-full min-w-[220px] rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-xs text-[color:var(--app-ink)]" placeholder="Motivo para revocar"></textarea>
                                                                @error('revocationReasons.'.$discount->id)
                                                                    <p class="text-[11px] font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                                                                @enderror
                                                                <button type="button" wire:click="revokeDiscount({{ $order->id }}, {{ $discount->id }})" class="app-muted-btn justify-center gap-2 px-3 py-2 text-xs text-rose-700">
                                                                    <iconify-icon icon="mdi:close-circle-outline" class="text-base"></iconify-icon>
                                                                    Revocar
                                                                </button>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if($this->canManageDiscounts)
                                    <div class="mt-4 rounded-2xl border border-[color:var(--app-stroke)] bg-white/92 p-4">
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Ajuste en caja</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Aplica un descuento adicional o de excepción. El motivo es obligatorio y quedará auditado.</p>
                                        <div class="mt-3 grid gap-3 md:grid-cols-2">
                                            <div>
                                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Nombre</label>
                                                <input type="text" wire:model="discountNames.{{ $order->id }}" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm" placeholder="Descuento en caja">
                                            </div>
                                            <div>
                                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Tipo</label>
                                                <select wire:model="discountTypes.{{ $order->id }}" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm">
                                                    <option value="percentage">Porcentaje</option>
                                                    <option value="fixed">Monto fijo</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="mt-3 grid gap-3 md:grid-cols-[180px_minmax(0,1fr)]">
                                            <div>
                                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Valor</label>
                                                <input type="number" min="0.01" step="0.01" wire:model="discountValues.{{ $order->id }}" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm" placeholder="10">
                                                @error('discountValues.'.$order->id)
                                                    <p class="mt-2 text-[11px] font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div>
                                                <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Motivo obligatorio</label>
                                                <textarea wire:model="discountReasons.{{ $order->id }}" rows="2" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm text-[color:var(--app-ink)]" placeholder="Explica por qué se ajusta la cuenta"></textarea>
                                                @error('discountReasons.'.$order->id)
                                                    <p class="mt-2 text-[11px] font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>
                                        <button type="button" wire:click="applyDiscount({{ $order->id }})" class="app-primary-btn mt-3 gap-2 text-sm">
                                            <iconify-icon icon="mdi:brightness-percent" class="text-lg"></iconify-icon>
                                            Aplicar descuento en caja
                                        </button>
                                    </div>
                                @endif

                                <div class="mt-4 space-y-2">
                                    @foreach($order->items->take(3) as $item)
                                        <div class="flex items-center justify-between gap-3 text-sm text-[color:var(--app-ink)]/86">
                                            <span class="truncate"><strong>{{ $item->quantity }}x</strong> {{ $item->display_name }}</span>
                                            <span>S/ {{ number_format($item->subtotal, 2) }}</span>
                                        </div>
                                    @endforeach
                                    @if($order->items->count() > 3)
                                        <p class="text-xs text-[color:var(--app-muted)]">+ {{ $order->items->count() - 3 }} líneas más</p>
                                    @endif
                                </div>

                                <div class="mt-5 flex flex-wrap gap-2">
                                    <form wire:submit.prevent="collectPayment({{ $order->id }})" x-on:submit="markLocalOrderUpdate({{ $order->id }}, 'paid')" class="flex-1">
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]" for="payment_method_{{ $order->id }}">Metodo de pago</label>
                                        <select id="payment_method_{{ $order->id }}" wire:model="selectedPaymentMethods.{{ $order->id }}" class="mb-3 block w-full rounded-xl border border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm text-[color:var(--app-ink)]" required>
                                            <option value="">Selecciona un metodo</option>
                                            @foreach($paymentMethods as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('selectedPaymentMethods.'.$order->id)
                                            <p class="mb-3 text-xs font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" wire:loading.attr="disabled" wire:target="collectPayment({{ $order->id }})" class="app-primary-btn flex w-full items-center justify-center gap-2 text-sm disabled:cursor-wait disabled:opacity-70">
                                            <iconify-icon icon="mdi:cash-check" class="text-lg"></iconify-icon>
                                            <span wire:loading.remove wire:target="collectPayment({{ $order->id }})">Marcar pagado</span>
                                            <span wire:loading wire:target="collectPayment({{ $order->id }})">Procesando...</span>
                                        </button>
                                    </form>
                                    <a href="{{ route('orders.show', $order) }}" class="app-muted-btn gap-2 text-sm">
                                        <iconify-icon icon="mdi:eye-outline" class="text-lg"></iconify-icon>
                                        Ver pedido
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="system-empty py-12 shadow-none">
                        <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:cash-check"></iconify-icon></span>
                        <span class="app-heading-chip">Caja al día</span>
                        <h3 class="mt-4 text-2xl font-semibold text-[color:var(--app-ink)]">No hay cuentas pendientes</h3>
                        <p class="mt-3 max-w-xl text-sm leading-7 text-[color:var(--app-muted)]">Cuando una orden llegue al estado entregada aparecerá aquí para cerrar el cobro.</p>
                    </div>
                @endif
            </div>
        </section>

        <section class="system-panel overflow-hidden">
            <div class="system-panel-head">
                <p class="system-kicker">Cobradas hoy</p>
                <h3 class="mt-2 text-xl font-semibold text-[color:var(--app-ink)]">Boletas recientes</h3>
                <p class="mt-2 text-sm text-[color:var(--app-muted)]">Imprime una boleta simple de las cuentas ya cerradas en la jornada.</p>
            </div>
            <div class="system-panel-body">
                @if($paidTodayOrders->isNotEmpty())
                    <div class="space-y-3">
                        @foreach($paidTodayOrders as $order)
                            <article class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/90 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-[color:var(--app-ink)]">{{ $order->order_number }} · {{ $order->table?->number ? 'Mesa '.$order->table->number : 'Sin mesa' }}</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">Pedido {{ $order->created_at->timezone(config('app.timezone'))->format('H:i') }} · Pagada {{ optional($order->paid_at)?->timezone(config('app.timezone'))->format('H:i') ?? '--:--' }}</p>
                                        <p class="mt-1 text-xs text-[color:var(--app-muted)]">{{ $order->payment_method_label ?? 'Metodo no registrado' }} · {{ $order->collectedBy?->name ?? 'Sin cajero' }}</p>
                                        @if($order->actionLogs->isNotEmpty())
                                            <p class="mt-1 text-xs text-[color:var(--app-brand)]">Ultimo registro: {{ $order->actionLogs->first()->description() }}</p>
                                        @endif
                                        @if($order->discount_total > 0)
                                            <p class="mt-1 text-xs text-[color:var(--app-success)]">Incluye descuento por S/ {{ number_format($order->discount_total, 2) }}</p>
                                        @endif
                                    </div>
                                    <span class="text-sm font-semibold text-[color:var(--app-success)]">S/ {{ number_format($order->total, 2) }}</span>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ route('payments.receipt', $order) }}" class="app-primary-btn gap-2 text-sm">
                                        <iconify-icon icon="mdi:printer-outline" class="text-lg"></iconify-icon>
                                        Imprimir boleta
                                    </a>
                                    <a href="{{ route('orders.show', $order) }}" class="app-muted-btn gap-2 text-sm">
                                        <iconify-icon icon="mdi:receipt-text-outline" class="text-lg"></iconify-icon>
                                        Ver detalle
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-white/78 px-5 py-10 text-center text-sm text-[color:var(--app-muted)]">
                        <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:printer-off-outline"></iconify-icon></span>
                        Todavía no hay boletas generadas hoy.
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>