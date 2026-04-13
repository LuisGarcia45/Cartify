<div
    x-data="{
        markLocalOrderUpdate(orderId, action) {
            window.markRestaurantOrdersRealtimeSuppression?.({ orderId, action });
        }
    }"
    x-on:restaurant-orders-updated.window="$wire.refreshOrders($event.detail)"
    data-orders-panel-audio
    data-restaurant-orders-realtime
    data-restaurant-id="{{ auth()->user()->restaurant?->id }}"
>
    @if($this->isKitchenSurface)
        <div class="mb-6 rounded-[26px] border border-[rgba(15,118,110,0.16)] bg-[linear-gradient(135deg,rgba(236,253,245,0.98),rgba(207,250,254,0.92))] px-5 py-4 text-sm text-teal-950 shadow-[0_16px_34px_rgba(15,118,110,0.08)]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-teal-700">Superficie dedicada</p>
                    <p class="mt-1 font-medium">Aqui solo se priorizan estados operativos de cocina y salida de platos.</p>
                </div>
                <span class="inline-flex rounded-full bg-teal-900 px-3 py-1 text-xs font-semibold text-white">Sin cobros ni edicion de menu</span>
            </div>
        </div>
    @endif

    <div class="mb-6 grid gap-4 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
        <div wire:ignore class="app-shell-panel flex flex-col gap-4 rounded-[24px] p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="relative flex h-11 w-11 items-center justify-center rounded-2xl bg-[rgba(37,99,235,0.1)] text-[color:var(--app-brand)]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span id="notification-badge" class="hidden absolute right-0 top-0 h-3 w-3 rounded-full bg-[color:var(--app-danger)] animate-pulse"></span>
                </div>
                <div>
                    <p class="text-sm font-medium text-[color:var(--app-ink)]">Notificaciones</p>
                    <p class="text-xs text-[color:var(--app-muted)]">Sonido <span id="sound-status" class="font-medium text-[color:var(--app-success)]">activado</span></p>
                </div>
            </div>
            <button type="button" data-audio-action="toggle" id="toggle-sound-btn" class="app-muted-btn w-full px-3 py-2 text-xs font-semibold sm:w-auto">
                Sonido activado
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="app-mini-stat">
                <div class="app-stat-head">
                    <div class="text-sm text-[color:var(--app-muted)]">Órdenes hoy</div>
                    <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:clipboard-list-outline"></iconify-icon></span>
                </div>
                <div class="text-3xl font-bold text-[color:var(--app-ink)]">{{ $stats['total_orders'] }}</div>
            </div>
            <div class="app-mini-stat">
                <div class="app-stat-head">
                    <div class="text-sm text-[color:var(--app-muted)]">Ventas hoy</div>
                    <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:cash-multiple"></iconify-icon></span>
                </div>
                <div class="text-3xl font-bold text-[color:var(--app-success)]">S/ {{ number_format($stats['total_revenue'], 2) }}</div>
            </div>
            <div class="app-mini-stat">
                <div class="app-stat-head">
                    <div class="text-sm text-[color:var(--app-muted)]">Pendientes</div>
                    <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:timer-sand"></iconify-icon></span>
                </div>
                <div class="text-3xl font-bold text-amber-700">{{ $stats['pending_count'] }}</div>
            </div>
        </div>
    </div>

    <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
        <div class="p-5 sm:p-6">
            {{-- Filtros --}}
            <div class="mb-6 flex flex-wrap gap-2">
                <button wire:click="setFilter(null)" 
                        class="px-4 py-2 rounded-xl text-sm font-medium transition {{ !$statusFilter ? 'bg-[linear-gradient(135deg,#2467d0,#0f3268)] text-white shadow-[0_12px_24px_rgba(27,86,184,0.24)]' : 'border border-[color:var(--app-stroke)] bg-white/90 text-[color:var(--app-muted)] hover:bg-[rgba(27,86,184,0.08)] hover:text-[color:var(--app-brand-deep)]' }}">
                    Todas
                </button>
                <button wire:click="setFilter('pending')" 
                        class="px-4 py-2 rounded-xl text-sm font-medium transition {{ $statusFilter === 'pending' ? 'bg-[linear-gradient(135deg,#f59e0b,#ea580c)] text-white shadow-[0_12px_24px_rgba(245,158,11,0.24)]' : 'border border-[color:var(--app-stroke)] bg-white/90 text-[color:var(--app-muted)] hover:bg-[rgba(245,158,11,0.12)] hover:text-amber-700' }}">
                    Pendientes
                </button>
                <button wire:click="setFilter('preparing')" 
                        class="px-4 py-2 rounded-xl text-sm font-medium transition {{ $statusFilter === 'preparing' ? 'bg-[linear-gradient(135deg,#eab308,#ca8a04)] text-white shadow-[0_12px_24px_rgba(202,138,4,0.24)]' : 'border border-[color:var(--app-stroke)] bg-white/90 text-[color:var(--app-muted)] hover:bg-[rgba(234,179,8,0.12)] hover:text-yellow-700' }}">
                    En preparación
                </button>
                <button wire:click="setFilter('ready')" 
                        class="px-4 py-2 rounded-xl text-sm font-medium transition {{ $statusFilter === 'ready' ? 'bg-[linear-gradient(135deg,#16a34a,#0f766e)] text-white shadow-[0_12px_24px_rgba(22,163,74,0.22)]' : 'border border-[color:var(--app-stroke)] bg-white/90 text-[color:var(--app-muted)] hover:bg-[rgba(35,132,95,0.12)] hover:text-emerald-700' }}">
                    Listas
                </button>
                @if(! $this->isKitchenSurface)
                    <button wire:click="setFilter('paid')" 
                            class="px-4 py-2 rounded-xl text-sm font-medium transition {{ $statusFilter === 'paid' ? 'bg-[linear-gradient(135deg,#475569,#0f3268)] text-white shadow-[0_12px_24px_rgba(15,50,104,0.18)]' : 'border border-[color:var(--app-stroke)] bg-white/90 text-[color:var(--app-muted)] hover:bg-[rgba(15,50,104,0.08)] hover:text-[color:var(--app-brand-deep)]' }}">
                        Pagadas
                    </button>
                @endif
            </div>


            {{-- Lista de órdenes --}}
            @if($orders->count() > 0)
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($orders as $order)
                        <div class="rounded-[24px] border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(238,245,255,0.94))] p-5 shadow-[0_14px_30px_rgba(15,50,104,0.08)] transition hover:-translate-y-0.5 hover:shadow-[0_20px_38px_rgba(15,50,104,0.12)]">
                            {{-- Header --}}
                            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-bold text-[color:var(--app-ink)]">{{ $order->order_number }}</h3>
                                    <p class="text-sm text-[color:var(--app-muted)]">
                                        @if($order->table)
                                            {{ $order->table->number }}
                                        @else
                                            Sin mesa
                                        @endif
                                    </p>
                                </div>
                                <x-order-status-badge :order="$order" class="px-3 py-1 text-xs" />
                            </div>

                            {{-- Hora --}}
                            <p class="mb-3 text-xs text-[color:var(--app-muted)]">{{ $order->created_at->format('H:i') }} · {{ $order->created_at->diffForHumans() }}</p>

                            {{-- Items --}}
                            <div class="mb-4 space-y-1">
                                @foreach($order->items as $item)
                                    <div class="text-sm text-[color:var(--app-ink)]/85">
                                        <span class="font-medium">{{ $item->quantity }}x</span> {{ $item->display_name }}
                                    </div>
                                @endforeach
                            </div>

                            {{-- Total --}}
                            <div class="mb-4 border-t border-[color:var(--app-stroke)] pt-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-sm font-medium text-[color:var(--app-muted)]">Total:</span>
                                    <span class="text-lg font-bold text-emerald-700">S/ {{ number_format($order->total, 2) }}</span>
                                </div>
                            </div>

                            {{-- Acciones --}}
                            <div class="flex flex-wrap gap-2">
                                @if($this->canProgressOrders && $order->status === 'pending')
                                        <button x-on:click="markLocalOrderUpdate({{ $order->id }}, 'confirmed')" wire:click="updateStatus({{ $order->id }}, 'confirmed')" 
                                            class="flex-1 rounded-xl bg-[linear-gradient(135deg,#2467d0,#0f3268)] px-3 py-2 text-sm font-medium text-white transition hover:brightness-105">
                                        <iconify-icon icon="mdi:check-circle-outline" class="mr-1 text-base"></iconify-icon>
                                        Confirmar
                                    </button>
                                @elseif($this->canProgressOrders && $order->status === 'confirmed')
                                        <button x-on:click="markLocalOrderUpdate({{ $order->id }}, 'preparing')" wire:click="updateStatus({{ $order->id }}, 'preparing')" 
                                            class="flex-1 rounded-xl bg-[linear-gradient(135deg,#eab308,#ca8a04)] px-3 py-2 text-sm font-medium text-white transition hover:brightness-105">
                                        <iconify-icon icon="mdi:pot-steam-outline" class="mr-1 text-base"></iconify-icon>
                                        Preparar
                                    </button>
                                @elseif($this->canProgressOrders && $order->status === 'preparing')
                                        <button x-on:click="markLocalOrderUpdate({{ $order->id }}, 'ready')" wire:click="updateStatus({{ $order->id }}, 'ready')" 
                                            class="flex-1 rounded-xl bg-[linear-gradient(135deg,#16a34a,#0f766e)] px-3 py-2 text-sm font-medium text-white transition hover:brightness-105">
                                        <iconify-icon icon="mdi:bell-check-outline" class="mr-1 text-base"></iconify-icon>
                                        Marcar Lista
                                    </button>
                                @elseif($this->canProgressOrders && $order->status === 'ready')
                                        <button x-on:click="markLocalOrderUpdate({{ $order->id }}, 'delivered')" wire:click="updateStatus({{ $order->id }}, 'delivered')" 
                                            class="flex-1 rounded-xl bg-[linear-gradient(135deg,#0ea5a0,#1b56b8)] px-3 py-2 text-sm font-medium text-white transition hover:brightness-105">
                                        <iconify-icon icon="mdi:truck-check-outline" class="mr-1 text-base"></iconify-icon>
                                        Entregar
                                    </button>
                                @endif

                                @if($this->canEditOrders && $order->isEditable())
                                    <button
                                        type="button"
                                        wire:click="openEditor({{ $order->id }})"
                                        class="rounded-xl bg-[rgba(27,86,184,0.12)] px-3 py-2 text-sm font-medium text-[color:var(--app-brand-deep)] transition hover:bg-[rgba(27,86,184,0.18)]">
                                        <iconify-icon icon="mdi:pencil-outline" class="mr-1 text-base"></iconify-icon>
                                        Editar
                                    </button>
                                @endif

                                          <a href="{{ route('orders.show', $order) }}" 
                                   class="rounded-xl border border-[color:var(--app-stroke)] bg-white/90 px-3 py-2 text-sm font-medium text-[color:var(--app-muted)] transition hover:bg-[rgba(27,86,184,0.08)] hover:text-[color:var(--app-brand-deep)]">
                                    <iconify-icon icon="mdi:eye-outline" class="mr-1 text-base"></iconify-icon>
                                    Ver
                                </a>

                                @if($this->canCancelOrders && in_array($order->status, ['pending', 'confirmed', 'preparing', 'ready', 'delivered'], true))
                                    <button
                                        type="button"
                                        wire:click="requestCancel({{ $order->id }})"
                                        class="rounded-xl bg-[rgba(200,75,92,0.12)] px-3 py-2 text-sm font-medium text-[color:var(--app-danger)] transition hover:bg-[rgba(200,75,92,0.18)]">
                                        <iconify-icon icon="mdi:close-circle-outline" class="mr-1 text-base"></iconify-icon>
                                        Cancelar
                                    </button>
                                @endif
                            </div>

                            @if($this->canCancelOrders && $confirmCancelOrderId === $order->id)
                                <div class="mt-3 rounded-2xl border border-[rgba(200,75,92,0.2)] bg-[rgba(200,75,92,0.08)] p-3">
                                    <p class="text-sm font-medium text-[color:var(--app-danger)]">Cancelar {{ $order->order_number }} sacara la orden del flujo activo.</p>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            x-on:click="markLocalOrderUpdate({{ $order->id }}, 'cancelled')"
                                            wire:click="cancelOrder({{ $order->id }})"
                                            class="rounded-xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-3 py-2 text-sm font-medium text-white transition hover:brightness-105">
                                            Confirmar cancelación
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="requestCancel({{ $order->id }})"
                                            class="rounded-xl border border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm font-medium text-[color:var(--app-muted)] transition hover:bg-[rgba(27,86,184,0.06)]">
                                            Mantener orden
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-12">
                    <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:clipboard-text-off-outline"></iconify-icon></span>
                    <h3 class="mt-2 text-sm font-medium text-[color:var(--app-ink)]">No hay órdenes</h3>
                    <p class="mt-1 text-sm text-[color:var(--app-muted)]">{{ $this->isKitchenSurface ? 'Los pedidos pendientes de cocina apareceran aqui.' : 'Las órdenes de los clientes aparecerán aquí' }}</p>
                </div>
            @endif
        </div>
    </div>

    @if($this->canEditOrders && $editingOrderId)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/45 px-4 py-4 sm:py-6">
            <div class="mx-auto flex min-h-full items-start justify-center sm:items-center">
                <div class="w-full max-w-6xl overflow-hidden rounded-[28px] border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(239,246,255,0.96))] shadow-2xl sm:rounded-3xl">
                <div class="flex flex-col gap-3 border-b border-[color:var(--app-stroke)] px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Editar pedido</p>
                        <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">{{ $editingOrderNumber }}</h3>
                    </div>
                    <button type="button" wire:click="closeEditor" class="rounded-2xl border border-[color:var(--app-stroke)] bg-white px-4 py-2 text-sm font-medium text-[color:var(--app-muted)] transition hover:bg-[rgba(27,86,184,0.06)] hover:text-[color:var(--app-brand-deep)] sm:w-auto">
                        Cerrar
                    </button>
                </div>

                <div class="grid gap-0 lg:grid-cols-[1.15fr_0.85fr]">
                    <div class="max-h-[calc(100vh-180px)] overflow-y-auto border-b border-[color:var(--app-stroke)] p-5 lg:max-h-[calc(90vh-88px)] lg:border-b-0 lg:border-r lg:p-6">
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-[color:var(--app-ink)]">Notas generales del pedido</label>
                                <textarea wire:model.live="editorNotes" rows="3" class="mt-2 w-full rounded-2xl border border-[color:var(--app-stroke)] bg-white px-4 py-3 text-sm text-[color:var(--app-ink)] focus:border-[color:var(--app-brand)] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[rgba(27,86,184,0.16)]"></textarea>
                            </div>

                            @error('editor')
                                <div class="rounded-2xl border border-[rgba(200,75,92,0.2)] bg-[rgba(200,75,92,0.08)] px-4 py-3 text-sm font-medium text-[color:var(--app-danger)]">
                                    {{ $message }}
                                </div>
                            @enderror

                            <div class="rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.94),rgba(229,239,252,0.74))] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Productos del pedido</p>
                                        <h4 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Ajusta cantidades o quita líneas</h4>
                                    </div>
                                    <span class="rounded-full bg-[linear-gradient(135deg,#2467d0,#0f3268)] px-3 py-1 text-xs font-semibold text-white">{{ count($editableItems) }} líneas</span>
                                </div>

                                <div class="mt-4 space-y-3">
                                    @forelse($editableItems as $index => $item)
                                        <div wire:key="{{ $item['line_key'] }}" class="rounded-2xl border border-[color:var(--app-stroke)] bg-white p-4 shadow-[0_10px_22px_rgba(15,50,104,0.05)]">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">{{ $item['name'] }}</p>
                                                    @if(($item['item_type'] ?? 'product') === 'combo')
                                                        <p class="mt-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-amber-700">Combo</p>
                                                    @endif
                                                    <p class="text-xs text-[color:var(--app-muted)]">S/ {{ number_format($item['unit_price'], 2) }} por unidad</p>
                                                </div>
                                                <button type="button" wire:click="removeEditableItem({{ $index }})" class="rounded-full bg-[rgba(200,75,92,0.12)] px-3 py-1 text-xs font-semibold text-[color:var(--app-danger)]">
                                                    Quitar
                                                </button>
                                            </div>

                                            <div class="mt-3 grid gap-3 md:grid-cols-[120px_minmax(0,1fr)_140px] md:items-start">
                                                <div>
                                                    <label class="text-xs font-semibold uppercase tracking-[0.12em] text-[color:var(--app-brand)]">Cantidad</label>
                                                    <input
                                                        type="number"
                                                        min="0"
                                                        value="{{ $item['quantity'] }}"
                                                        wire:change="updateEditableItemQuantity({{ $index }}, $event.target.value)"
                                                        class="mt-2 w-full rounded-2xl border border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm text-[color:var(--app-ink)]">
                                                </div>
                                                <div>
                                                    <label class="text-xs font-semibold uppercase tracking-[0.12em] text-[color:var(--app-brand)]">Nota de la línea</label>
                                                    <textarea wire:model.live="editableItems.{{ $index }}.notes" rows="2" class="mt-2 w-full rounded-2xl border border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm text-[color:var(--app-ink)]"></textarea>
                                                </div>
                                                <div>
                                                    <label class="text-xs font-semibold uppercase tracking-[0.12em] text-amber-700">Subtotal</label>
                                                    <div class="mt-2 rounded-2xl bg-[linear-gradient(135deg,#0f3268,#1b56b8)] px-4 py-3 text-sm font-semibold text-white">
                                                        S/ {{ number_format($item['unit_price'] * $item['quantity'], 2) }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-white px-5 py-8 text-center text-sm text-[color:var(--app-muted)]">
                                            El pedido no tiene líneas editables.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <aside class="max-h-[calc(100vh-180px)] overflow-y-auto bg-white/70 p-5 lg:max-h-[calc(90vh-88px)] lg:p-6">
                        <div class="rounded-3xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.94),rgba(229,246,245,0.78))] p-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-accent)]">Agregar líneas</p>
                            <h4 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Busca productos y combos</h4>

                            <input
                                wire:model.live.debounce.250ms="editorSearch"
                                type="text"
                                placeholder="Ej. Inca Kola, ceviche..."
                                class="mt-4 w-full rounded-2xl border border-[color:var(--app-stroke)] bg-white px-4 py-3 text-sm text-[color:var(--app-ink)] placeholder:text-[color:var(--app-muted)] focus:border-[color:var(--app-brand)] focus:outline-none focus:ring-2 focus:ring-[rgba(27,86,184,0.16)]">

                            <div class="mt-4 space-y-3">
                                @forelse($editorProducts as $product)
                                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white p-4 shadow-[0_10px_22px_rgba(15,50,104,0.05)]">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold text-[color:var(--app-ink)]">{{ $product->name }}</p>
                                                <p class="mt-1 text-xs text-[color:var(--app-muted)]">{{ $product->stockStatusLabel() }}</p>
                                            </div>
                                            <span class="rounded-full bg-[linear-gradient(135deg,#0f3268,#1b56b8)] px-3 py-1 text-xs font-semibold text-white">
                                                S/ {{ number_format($product->price, 2) }}
                                            </span>
                                        </div>

                                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $product->is_available ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                                                {{ $product->is_available ? 'Disponible' : 'No disponible' }}
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="addProductToEditor({{ $product->id }})"
                                                @disabled(! $product->canFulfillQuantity())
                                                class="rounded-2xl px-4 py-2 text-sm font-medium transition {{ $product->canFulfillQuantity() ? 'bg-[linear-gradient(135deg,#2467d0,#0f3268)] text-white hover:brightness-105' : 'cursor-not-allowed bg-slate-200 text-slate-500' }}">
                                                Agregar
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-white px-5 py-8 text-center text-sm text-[color:var(--app-muted)]">
                                        No hay productos que coincidan con la búsqueda.
                                    </div>
                                @endforelse
                            </div>

                            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">Combos disponibles</p>
                                        <p class="mt-1 text-sm text-[color:var(--app-muted)]">Agrega packs completos sin reconstruirlos producto por producto.</p>
                                    </div>
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ count($editorCombos) }}</span>
                                </div>

                                <div class="mt-4 space-y-3">
                                    @forelse($editorCombos as $combo)
                                        <div class="rounded-2xl border border-amber-200 bg-white p-4 shadow-[0_10px_22px_rgba(120,53,15,0.05)]">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold text-[color:var(--app-ink)]">{{ $combo->name }}</p>
                                                    <p class="mt-1 text-xs text-[color:var(--app-muted)]">{{ $combo->summaryLabel() }}</p>
                                                </div>
                                                <span class="rounded-full bg-[linear-gradient(135deg,#b45309,#7c2d12)] px-3 py-1 text-xs font-semibold text-white">S/ {{ number_format($combo->price, 2) }}</span>
                                            </div>

                                            <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $combo->is_available ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700' }}">
                                                    {{ $combo->is_available ? 'Disponible' : 'No disponible' }}
                                                </span>
                                                <button
                                                    type="button"
                                                    wire:click="addComboToEditor({{ $combo->id }})"
                                                    @disabled(! $combo->canFulfillQuantity())
                                                    class="rounded-2xl px-4 py-2 text-sm font-medium transition {{ $combo->canFulfillQuantity() ? 'bg-[linear-gradient(135deg,#b45309,#7c2d12)] text-white hover:brightness-105' : 'cursor-not-allowed bg-slate-200 text-slate-500' }}">
                                                    Agregar combo
                                                </button>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="rounded-2xl border border-dashed border-amber-200 bg-white px-5 py-8 text-center text-sm text-[color:var(--app-muted)]">
                                            No hay combos que coincidan con la búsqueda.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 rounded-3xl bg-[linear-gradient(135deg,#0f3268,#1b56b8,#0ea5a0)] p-4 text-white shadow-[0_18px_36px_rgba(15,50,104,0.22)]">
                            <div class="flex items-center justify-between text-sm">
                                <span>Total actualizado</span>
                                <span class="text-xl font-semibold">S/ {{ number_format($this->editorTotal, 2) }}</span>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                            <button type="button" x-on:click="markLocalOrderUpdate(@js($editingOrderId), 'edited')" wire:click="saveOrderChanges" class="w-full rounded-2xl bg-[linear-gradient(135deg,#16a34a,#0f766e)] px-4 py-3 text-sm font-semibold text-white transition hover:brightness-105 sm:flex-1">
                                Guardar cambios
                            </button>
                            <button type="button" wire:click="closeEditor" class="w-full rounded-2xl border border-[color:var(--app-stroke)] bg-white px-4 py-3 text-sm font-medium text-[color:var(--app-muted)] transition hover:bg-[rgba(27,86,184,0.06)] hover:text-[color:var(--app-brand-deep)] sm:w-auto">
                                Cancelar
                            </button>
                        </div>
                    </aside>
                </div>
            </div>
            </div>
        </div>
    @endif
</div>