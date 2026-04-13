<div
    x-data="{
        pendingDeleteTable: null,
        requestDeleteTable(tableId, tableNumber) {
            this.pendingDeleteTable = { tableId, tableNumber };
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'confirm-table-delete' }));
        },
        confirmDeleteTable() {
            if (!this.pendingDeleteTable) {
                return;
            }

            window.markRestaurantTablesRealtimeSuppression?.({ tableId: this.pendingDeleteTable.tableId, status: 'deleted' });
            window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-table-delete' }));
            $wire.deleteTable(this.pendingDeleteTable.tableId);
            this.pendingDeleteTable = null;
        }
    }"
    x-on:restaurant-tables-updated.window="$wire.refreshTables()"
    data-restaurant-tables-realtime
    data-restaurant-id="{{ auth()->user()->restaurant?->id }}"
>
    @if($errors->any())
        <div class="system-note-danger text-[color:var(--app-danger)]">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="system-panel overflow-hidden">
        <div class="p-6">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <p class="text-sm text-[color:var(--app-muted)]">Gestiona las mesas de tu restaurante y genera códigos QR</p>
                </div>
                <div class="flex gap-3">
                    @if($tables->count() > 0)
                        <a href="{{ route('tables.qr.download-all') }}" class="app-muted-btn gap-2 text-sm">
                            <iconify-icon icon="mdi:download-multiple-outline" class="text-lg"></iconify-icon>
                            Descargar todos los QR
                        </a>
                    @endif
                    <a href="{{ route('tables.create') }}" class="app-primary-btn gap-2 text-sm">
                        <iconify-icon icon="mdi:table-plus" class="text-lg"></iconify-icon>
                        Nueva Mesa
                    </a>
                </div>
            </div>

            @if($tables->count() > 0)
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($tables as $table)
                        <div class="rounded-[24px] border border-[color:var(--app-stroke)] bg-[linear-gradient(180deg,rgba(255,255,255,0.98),rgba(241,247,252,0.94))] p-5 shadow-[0_12px_28px_rgba(20,53,96,0.06)] transition hover:border-[rgba(29,99,201,0.18)] hover:shadow-[0_18px_36px_rgba(20,53,96,0.08)]">
                            <div class="mb-3 flex items-start justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-[color:var(--app-ink)]">{{ $table->number }}</h3>
                                    <p class="text-sm text-[color:var(--app-muted)]">Capacidad: {{ $table->capacity }} personas</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-medium
                                    {{ $table->status === 'available' ? 'bg-[rgba(35,132,95,0.14)] text-[color:var(--app-success)]' : '' }}
                                    {{ $table->status === 'occupied' ? 'bg-[rgba(200,75,92,0.14)] text-[color:var(--app-danger)]' : '' }}
                                    {{ $table->status === 'reserved' ? 'bg-[rgba(217,119,6,0.14)] text-amber-700' : '' }}">
                                    {{ $table->statusLabel() }}
                                </span>
                            </div>

                            @if($table->currentOrder)
                                <div class="mb-3 rounded-2xl border border-[rgba(29,99,201,0.14)] bg-[rgba(29,99,201,0.08)] p-3">
                                    <p class="text-sm font-medium text-[color:var(--app-brand-deep)]">Orden activa: {{ $table->currentOrder->order_number }}</p>
                                    <p class="mt-1 text-xs text-[color:var(--app-brand)]">Total: S/ {{ number_format($table->currentOrder->total, 2) }}</p>
                                </div>
                            @endif

                            <div class="mt-4 flex gap-2">
                                <a href="{{ route('tables.qr', $table) }}" class="flex-1 inline-flex items-center justify-center rounded-2xl bg-[color:var(--app-accent)] px-3 py-2 text-sm font-medium text-white transition hover:bg-[#0c6763]">
                                    <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                    </svg>
                                    Ver QR
                                </a>
                                <a href="{{ route('tables.edit', $table) }}" class="app-muted-btn px-3 py-2 text-sm font-medium">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                <button type="button" x-on:click="requestDeleteTable({{ $table->id }}, @js($table->number))" class="rounded-2xl bg-[rgba(200,75,92,0.12)] px-3 py-2 text-sm font-medium text-[color:var(--app-danger)] transition hover:bg-[rgba(200,75,92,0.18)]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="system-empty py-12 text-center shadow-none">
                    <svg class="mx-auto h-12 w-12 text-[color:var(--app-muted)]/70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-[color:var(--app-ink)]">No hay mesas</h3>
                    <p class="mt-1 text-sm text-[color:var(--app-muted)]">Comienza creando tu primera mesa.</p>
                    <div class="mt-6">
                        <a href="{{ route('tables.create') }}" class="app-primary-btn gap-2 text-sm">
                            <iconify-icon icon="mdi:table-plus" class="text-lg"></iconify-icon>
                            Nueva Mesa
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <x-modal name="confirm-table-delete" focusable maxWidth="lg">
        <div class="p-6 sm:p-7" x-on:close="pendingDeleteTable = null">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[rgba(200,75,92,0.12)] text-[color:var(--app-danger)]">
                    <iconify-icon icon="mdi:table-remove" class="text-[1.4rem]"></iconify-icon>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--app-danger)]">Eliminar mesa</p>
                    <h3 class="mt-1 text-xl font-semibold text-[color:var(--app-ink)]">Confirmar eliminación</h3>
                    <p class="mt-3 text-sm leading-6 text-[color:var(--app-muted)]">
                        La mesa <span class="font-semibold text-[color:var(--app-ink)]" x-text="pendingDeleteTable?.tableNumber ?? ''"></span> se eliminará del panel y dejará de estar disponible para QR y pedidos.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    x-on:click="pendingDeleteTable = null; window.dispatchEvent(new CustomEvent('close-modal', { detail: 'confirm-table-delete' }))"
                    class="app-muted-btn justify-center px-5 py-3 text-sm font-medium"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    x-on:click="confirmDeleteTable()"
                    class="rounded-2xl bg-[linear-gradient(135deg,#d35b68,#b33c4b)] px-5 py-3 text-sm font-semibold text-white transition hover:brightness-105"
                >
                    Eliminar mesa
                </button>
            </div>
        </div>
    </x-modal>
</div>