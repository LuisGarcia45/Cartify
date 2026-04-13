<div class="space-y-6" x-data="{
    requestCreateOrder(isReserved) {
        if (isReserved) {
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-reserved-table-order' }));
            return;
        }

        $wire.createOrder();
    },
    confirmReservedOrder() {
        window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-reserved-table-order' }));
        $wire.createOrder();
    }
}" x-on:restaurant-tables-updated.window="$wire.refreshTables()" data-restaurant-tables-realtime data-restaurant-id="{{ auth()->user()->restaurant?->id }}">
    <div class="grid gap-6 xl:h-[calc(100vh-8.75rem)] xl:grid-cols-[280px_minmax(0,1fr)_360px] xl:items-stretch">
        <aside class="app-shell-panel flex min-h-0 h-full flex-col rounded-3xl p-4 xl:overflow-hidden">
            <div class="flex items-start gap-3">
                <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:table-furniture"></iconify-icon></span>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-muted)]">Mesa activa</p>
                    <h2 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Selecciona una mesa</h2>
                    <p class="text-sm text-[color:var(--app-muted)]">Las mesas reservadas requieren confirmacion antes de enviar la orden a cocina.</p>
                </div>
            </div>

            <div class="mt-4 min-h-0 space-y-2 overflow-y-auto pr-1">
                @foreach($tables as $table)
                    @php
                        $statusTextClass = match ($table->status) {
                            'available' => 'text-[color:var(--app-success)]',
                            'reserved' => 'text-amber-700',
                            default => 'text-[color:var(--app-danger)]',
                        };

                        $statusDotClass = match ($table->status) {
                            'available' => 'bg-[color:var(--app-success)]',
                            'reserved' => 'bg-amber-500',
                            default => 'bg-[color:var(--app-danger)]',
                        };
                    @endphp

                    <button
                        type="button"
                        wire:click="$set('selectedTable', {{ $table->id }})"
                        class="w-full rounded-2xl border px-3 py-3 text-left transition {{ $selectedTable == $table->id ? 'border-[color:var(--app-brand)] bg-[rgba(29,99,201,0.08)] shadow-sm' : 'border-[color:var(--app-stroke)] bg-[rgba(255,255,255,0.72)] hover:border-[rgba(29,99,201,0.18)] hover:bg-white' }}">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-[color:var(--app-ink)]">Mesa {{ $table->number }}</p>
                                <p class="text-xs {{ $statusTextClass }}">
                                    {{ $table->statusLabel() }}
                                </p>
                            </div>
                            <span class="h-3 w-3 rounded-full {{ $statusDotClass }}"></span>
                        </div>
                    </button>
                @endforeach
            </div>
        </aside>

        <section class="app-shell-panel flex min-h-0 h-full flex-col rounded-3xl p-4 xl:overflow-hidden">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex items-start gap-3">
                    <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:silverware-fork-knife"></iconify-icon></span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-muted)]">Carta</p>
                        <h2 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Buscar productos y combos</h2>
                    </div>
                </div>
                <div class="flex w-full flex-col gap-2 sm:max-w-md sm:flex-row">
                    <input
                        wire:model.live.debounce.250ms="search"
                        wire:keydown.enter.prevent="searchProducts"
                        type="text"
                        placeholder="Ej. Ceviche, chicha, pasta..."
                        class="app-input flex-1 rounded-2xl border-[color:var(--app-stroke)] bg-white/80 px-4 py-3 text-sm placeholder:text-[color:var(--app-muted)]/70 focus:border-[color:var(--app-brand)] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[rgba(29,99,201,0.16)]">
                    <button
                        type="button"
                        wire:click="searchProducts"
                        class="app-muted-btn w-full rounded-2xl px-4 py-3 text-sm font-medium sm:w-auto">
                        <iconify-icon icon="mdi:magnify" class="mr-1 text-lg"></iconify-icon>
                        Buscar
                    </button>
                </div>
            </div>

            <div class="mt-4 grid min-h-0 gap-3 overflow-y-auto pr-1 md:grid-cols-2">
                @forelse($products as $product)
                    @php
                        $canOrderProduct = $product->canFulfillQuantity();
                        $buttonLabel = ! $product->is_available
                            ? 'No disponible'
                            : ($product->usesStockTracking() && ! $product->hasStock() ? 'Sin existencias' : 'Agregar al carrito');
                    @endphp

                    <article class="rounded-2xl border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.92),rgba(241,247,252,0.84))] p-4 transition {{ $canOrderProduct ? 'hover:border-[rgba(29,99,201,0.2)] hover:bg-white hover:shadow-sm' : 'opacity-80' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-semibold text-[color:var(--app-ink)]">{{ $product->name }}</h3>
                                @if($product->description)
                                    <p class="mt-1 line-clamp-2 text-xs text-[color:var(--app-muted)]">{{ $product->description }}</p>
                                @endif
                            </div>
                            <span class="shrink-0 rounded-full bg-[color:var(--app-brand-deep)] px-3 py-1 text-xs font-semibold text-white">
                                S/ {{ number_format($product->price, 2) }}
                            </span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                            <span class="rounded-full px-3 py-1 {{ $product->is_available ? 'bg-[rgba(35,132,95,0.14)] text-[color:var(--app-success)]' : 'bg-[rgba(200,75,92,0.14)] text-[color:var(--app-danger)]' }}">
                                {{ $product->is_available ? 'Disponible' : 'No disponible' }}
                            </span>
                            <span class="rounded-full px-3 py-1 {{ $product->usesStockTracking() ? ($product->hasStock() ? 'bg-[rgba(29,99,201,0.14)] text-[color:var(--app-brand-deep)]' : 'bg-[rgba(217,119,6,0.14)] text-amber-700') : 'bg-[rgba(97,117,138,0.14)] text-[color:var(--app-ink)]/78' }}">
                                {{ $product->stockStatusLabel() }}
                            </span>
                        </div>
                        <button
                            type="button"
                            wire:click="addToCart({{ $product->id }})"
                            @disabled(! $canOrderProduct)
                            class="mt-4 inline-flex w-full items-center justify-center rounded-2xl px-4 py-2.5 text-sm font-medium transition {{ $canOrderProduct ? 'bg-[color:var(--app-brand)] text-white hover:bg-[color:var(--app-brand-deep)]' : 'cursor-not-allowed bg-[rgba(97,117,138,0.14)] text-[color:var(--app-muted)]' }}">
                            @if($canOrderProduct)
                                <iconify-icon icon="mdi:cart-plus" class="mr-1 text-lg"></iconify-icon>
                            @endif
                            {{ $buttonLabel }}
                        </button>
                    </article>
                @empty
                    <div class="md:col-span-2 rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-[rgba(255,255,255,0.72)] px-6 py-10 text-center text-sm text-[color:var(--app-muted)]">
                        <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:food-off-outline"></iconify-icon></span>
                        No hay productos que coincidan con tu búsqueda.
                    </div>
                @endforelse

                @if($combos->isNotEmpty())
                    <div class="md:col-span-2 pt-2">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">Combos</p>
                                <p class="mt-1 text-sm text-[color:var(--app-muted)]">Packs listos para vender como una sola línea.</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ $combos->count() }} disponibles</span>
                        </div>

                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach($combos as $combo)
                                @php
                                    $canOrderCombo = $combo->canFulfillQuantity();
                                @endphp
                                <article class="rounded-2xl border border-amber-200 bg-[linear-gradient(180deg,rgba(255,251,235,0.96),rgba(255,255,255,0.9))] p-4 transition {{ $canOrderCombo ? 'hover:border-amber-300 hover:bg-white hover:shadow-sm' : 'opacity-80' }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-semibold text-[color:var(--app-ink)]">{{ $combo->name }}</h3>
                                            @if($combo->description)
                                                <p class="mt-1 line-clamp-2 text-xs text-[color:var(--app-muted)]">{{ $combo->description }}</p>
                                            @endif
                                        </div>
                                        <span class="shrink-0 rounded-full bg-amber-700 px-3 py-1 text-xs font-semibold text-white">S/ {{ number_format($combo->price, 2) }}</span>
                                    </div>
                                    <div class="mt-3 space-y-1 text-xs text-[color:var(--app-muted)]">
                                        @foreach($combo->comboItems as $comboItem)
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="truncate">{{ $comboItem->product?->name ?? 'Producto' }}</span>
                                                <span>x{{ $comboItem->quantity }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="addComboToCart({{ $combo->id }})"
                                        @disabled(! $canOrderCombo)
                                        class="mt-4 inline-flex w-full items-center justify-center rounded-2xl px-4 py-2.5 text-sm font-medium transition {{ $canOrderCombo ? 'bg-amber-700 text-white hover:bg-amber-800' : 'cursor-not-allowed bg-[rgba(97,117,138,0.14)] text-[color:var(--app-muted)]' }}">
                                        @if($canOrderCombo)
                                            <iconify-icon icon="mdi:cart-plus" class="mr-1 text-lg"></iconify-icon>
                                        @endif
                                        {{ $canOrderCombo ? 'Agregar combo al carrito' : 'No disponible' }}
                                    </button>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <aside class="app-shell-panel flex min-h-0 h-full flex-col rounded-3xl p-4 xl:overflow-hidden">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:cart-outline"></iconify-icon></span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-muted)]">Orden actual</p>
                        <h2 class="mt-1 text-lg font-semibold text-[color:var(--app-ink)]">Carrito</h2>
                    </div>
                </div>
                <span class="rounded-full bg-[color:var(--app-brand-deep)] px-3 py-1 text-xs font-semibold text-white">
                    {{ count($cart) }} items
                </span>
            </div>

            @php
                $activeTable = $selectedTable ? $tables->firstWhere('id', (int) $selectedTable) : null;
            @endphp

            <div class="mt-4 min-h-0 flex-1 overflow-y-auto pr-1">
                <div class="space-y-4">
                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/78 px-4 py-3">
                        @if($activeTable)
                            @php
                                $activeTableStatusTextClass = match ($activeTable->status) {
                                    'available' => 'text-[color:var(--app-success)]',
                                    'reserved' => 'text-amber-700',
                                    default => 'text-[color:var(--app-danger)]',
                                };

                                $activeTableStatusMessage = match ($activeTable->status) {
                                    'available' => 'Disponible para una nueva orden',
                                    'reserved' => 'Mesa reservada',
                                    default => 'Actualmente ocupada',
                                };
                            @endphp

                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Mesa seleccionada</p>
                            <p class="mt-2 text-sm font-semibold text-[color:var(--app-ink)]">Mesa {{ $activeTable->number }}</p>
                            <p class="mt-1 text-xs {{ $activeTableStatusTextClass }}">
                                {{ $activeTableStatusMessage }}
                            </p>
                            @if($activeTable->isReserved())
                                <div class="mt-3 rounded-2xl border border-[rgba(217,119,6,0.22)] bg-[rgba(217,119,6,0.1)] px-3 py-2 text-xs font-medium text-amber-800">
                                    Al enviar a cocina se mostrara una confirmacion para indicar que los clientes de la reserva ya ocuparon la mesa.
                                </div>
                            @endif
                        @else
                            <p class="text-sm text-[color:var(--app-muted)]">Selecciona una mesa desde la columna izquierda para continuar.</p>
                        @endif
                    </div>

                    @if(count($cart) === 0)
                        <div class="rounded-2xl border border-dashed border-[color:var(--app-stroke)] bg-[rgba(255,255,255,0.72)] px-5 py-8 text-center text-sm text-[color:var(--app-muted)]">
                            <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:cart-off"></iconify-icon></span>
                            Aun no agregaste productos al carrito.
                        </div>
                    @else
                        @error('cart')
                            <div class="rounded-2xl border border-[rgba(200,75,92,0.22)] bg-[rgba(200,75,92,0.1)] px-4 py-3 text-sm font-medium text-[color:var(--app-danger)]">
                                {{ $message }}
                            </div>
                        @enderror

                        <div class="space-y-3">
                            @foreach($cart as $i => $item)
                                <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-[rgba(255,255,255,0.74)] p-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-[color:var(--app-ink)]">{{ $item['name'] }}</p>
                                            @if(($item['item_type'] ?? 'product') === 'combo')
                                                <p class="mt-1 text-[11px] font-semibold uppercase tracking-[0.12em] text-amber-700">Combo</p>
                                            @endif
                                            <p class="text-xs text-[color:var(--app-muted)]">Unitario: S/ {{ number_format($item['unit_price'], 2) }}</p>
                                        </div>
                                        <button type="button" wire:click="removeFromCart({{ $i }})" class="rounded-full bg-[rgba(200,75,92,0.12)] px-2.5 py-1 text-xs font-semibold text-[color:var(--app-danger)]">
                                            <iconify-icon icon="mdi:trash-can-outline" class="mr-1 text-sm"></iconify-icon>
                                            Quitar
                                        </button>
                                    </div>

                                    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <input
                                            type="number"
                                            min="1"
                                            value="{{ $item['quantity'] }}"
                                            wire:change="updateQuantity({{ $i }}, $event.target.value)"
                                            class="app-input w-20 rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm">
                                        <div class="text-sm font-semibold text-[color:var(--app-ink)]">
                                            S/ {{ number_format($item['subtotal'], 2) }}
                                        </div>
                                    </div>

                                    @if(isset($this->cartAvailabilityMessages[$item['availability_key']]))
                                        <p class="mt-2 text-xs font-medium text-[color:var(--app-danger)]">
                                            {{ $this->cartAvailabilityMessages[$item['availability_key']] }}
                                        </p>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="space-y-4 border-t border-[color:var(--app-stroke)] pt-4">
                    <div class="rounded-2xl border border-[color:var(--app-stroke)] bg-white/80 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-brand)]">Descuento</p>
                                <p class="mt-1 text-sm text-[color:var(--app-muted)]">Puedes aplicar un ajuste manual antes de enviar la orden.</p>
                            </div>
                            @if($hasManualDiscount)
                                <button type="button" wire:click="removeManualDiscount" class="rounded-full bg-[rgba(200,75,92,0.12)] px-3 py-1 text-xs font-semibold text-[color:var(--app-danger)]">
                                    Quitar
                                </button>
                            @endif
                        </div>

                        <label class="mt-4 flex items-center gap-3 text-sm font-medium text-[color:var(--app-ink)]">
                            <input type="checkbox" wire:model.live="hasManualDiscount" class="rounded border-[color:var(--app-stroke)] text-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.16)]">
                            Aplicar descuento manual a la cuenta
                        </label>

                        @if($hasManualDiscount)
                            <div class="mt-4 grid gap-3">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Nombre</label>
                                        <input type="text" wire:model.live.debounce.250ms="manualDiscountName" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm" placeholder="Ej. Cliente frecuente">
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Tipo</label>
                                        <select wire:model.live="manualDiscountType" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm">
                                            <option value="percentage">Porcentaje</option>
                                            <option value="fixed">Monto fijo</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-[minmax(0,0.7fr)_minmax(0,1fr)]">
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Valor</label>
                                        <input type="number" min="0.01" step="0.01" wire:model.live.debounce.250ms="manualDiscountValue" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm" placeholder="{{ $manualDiscountType === 'percentage' ? '10' : '5.00' }}">
                                        @error('manualDiscountValue')
                                            <p class="mt-2 text-xs font-medium text-[color:var(--app-danger)]">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-[0.14em] text-[color:var(--app-muted)]">Motivo</label>
                                        <input type="text" wire:model.live.debounce.250ms="manualDiscountReason" class="app-input w-full rounded-xl border-[color:var(--app-stroke)] bg-white px-3 py-2 text-sm" placeholder="Cortesía, incidencia, fidelización...">
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-[color:var(--app-brand-deep)] p-4 text-white">
                        <div class="space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span>Subtotal</span>
                                <span>S/ {{ number_format($this->cartSubtotal, 2) }}</span>
                            </div>
                            @if($this->cartDiscountTotal > 0)
                                <div class="flex items-center justify-between gap-3 text-emerald-100">
                                    <span>Descuento</span>
                                    <span>- S/ {{ number_format($this->cartDiscountTotal, 2) }}</span>
                                </div>
                            @endif
                            <div class="flex items-center justify-between gap-3 border-t border-white/15 pt-2 text-base font-semibold">
                                <span>Total</span>
                                <span class="text-lg">S/ {{ number_format($this->cartTotal, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    @if(count($this->cartAppliedDiscounts) > 0)
                        <div class="rounded-2xl border border-[rgba(35,132,95,0.18)] bg-[rgba(240,253,244,0.9)] px-3 py-3">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[color:var(--app-success)]">Descuentos aplicados</p>
                            <div class="mt-2 space-y-1.5">
                                @foreach($this->cartAppliedDiscounts as $discount)
                                    @php
                                        $discountMeta = $discount['meta'] ?? [];
                                        $discountScopeType = $discountMeta['scope_type'] ?? null;
                                        $eligibleQuantity = (int) ($discountMeta['eligible_quantity'] ?? 0);
                                        $discountDescriptor = ($discount['is_automatic'] ?? false) ? 'Automático' : 'Manual';

                                        if (($discount['is_automatic'] ?? false) && ($discount['type'] ?? null) === 'fixed' && $discountScopeType === 'product' && $eligibleQuantity > 0) {
                                            $discountDescriptor .= ' · S/ '.number_format((float) ($discount['value'] ?? 0), 2).' por unidad · '.$eligibleQuantity.' uds.';
                                        } elseif (($discount['is_automatic'] ?? false) && ($discount['type'] ?? null) === 'percentage' && $discountScopeType === 'product') {
                                            $discountDescriptor .= ' · '.rtrim(rtrim(number_format((float) ($discount['value'] ?? 0), 2), '0'), '.').'% sobre producto';
                                        }

                                        if (!empty($discount['reason'])) {
                                            $discountDescriptor .= ' · '.$discount['reason'];
                                        }
                                    @endphp
                                    <div class="flex items-start justify-between gap-3 rounded-xl bg-white/55 px-2.5 py-2 text-sm">
                                        <div class="min-w-0">
                                            <p class="truncate text-[13px] font-medium leading-5 text-[color:var(--app-ink)]">{{ $discount['name'] }}</p>
                                            <p class="truncate text-[11px] leading-4 text-[color:var(--app-muted)]">{{ $discountDescriptor }}</p>
                                        </div>
                                        <span class="shrink-0 text-[13px] font-semibold leading-5 text-[color:var(--app-success)]">- S/ {{ number_format((float) ($discount['amount'] ?? 0), 2) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @error('selectedTable')
                        <div class="text-sm text-[color:var(--app-danger)]">{{ $message }}</div>
                    @enderror

                    <button
                        type="button"
                        wire:loading.attr="disabled"
                        @disabled(! $selectedTable)
                        x-on:click="requestCreateOrder(@js($activeTable?->isReserved() ?? false))"
                        class="w-full rounded-2xl bg-[color:var(--app-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#0c6763] disabled:cursor-not-allowed disabled:bg-[rgba(15,124,120,0.34)]">
                        <span wire:loading.remove wire:target="createOrder"><iconify-icon icon="mdi:send-circle-outline" class="mr-1 text-lg"></iconify-icon>Enviar a cocina</span>
                        <span wire:loading wire:target="createOrder">Enviando...</span>
                    </button>
                        </div>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    <x-modal name="confirm-reserved-table-order" focusable maxWidth="lg">
        <div class="p-6 sm:p-7">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(217,119,6,0.16)] text-amber-700">
                    <iconify-icon icon="mdi:calendar-clock-outline" class="text-2xl"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-amber-700">Mesa reservada</p>
                    <h3 class="mt-2 text-lg font-semibold text-[color:var(--app-ink)]">Confirmar envio a cocina</h3>
                    <p class="mt-2 text-sm leading-6 text-[color:var(--app-muted)]">
                        Estas a punto de crear una orden para una mesa reservada. Confirma que los clientes que hicieron la reserva ya llegaron y que la mesa ya esta siendo ocupada.
                    </p>
                </div>
            </div>

            <div class="mt-5 rounded-2xl border border-[rgba(217,119,6,0.2)] bg-[rgba(255,248,235,0.9)] px-4 py-3 text-sm text-amber-900">
                Al confirmar, la orden se enviara a cocina y la mesa pasara a estado ocupada.
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-reserved-table-order' }))"
                    class="app-muted-btn w-full rounded-2xl px-4 py-3 text-sm font-medium sm:w-auto"
                >
                    Cancelar
                </button>

                <button
                    type="button"
                    x-on:click="confirmReservedOrder()"
                    wire:loading.attr="disabled"
                    wire:target="createOrder"
                    class="w-full rounded-2xl bg-amber-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:bg-amber-300 sm:w-auto"
                >
                    <span wire:loading.remove wire:target="createOrder">Confirmar y enviar</span>
                    <span wire:loading wire:target="createOrder">Enviando...</span>
                </button>
            </div>
        </div>
    </x-modal>

</div>