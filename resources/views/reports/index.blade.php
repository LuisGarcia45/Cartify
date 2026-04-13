<x-app-layout>
    <x-slot name="header">
        <div class="app-page-title-row">
            <span class="app-page-icon" aria-hidden="true">
                <iconify-icon icon="mdi:chart-box-outline"></iconify-icon>
            </span>
            <div>
                <p class="system-kicker">Analitica</p>
                <h2 class="text-3xl font-semibold leading-tight text-[color:var(--app-ink)]">{{ __('Reportes de Ventas') }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-[color:var(--app-muted)]">Fondos mas limpios, bloques mas legibles y acentos azules para destacar informacion clave.</p>
            </div>
        </div>
    </x-slot>

    @php
        $salesByDayChart = $salesByDay->map(fn ($day) => [
            'label' => \Carbon\Carbon::parse($day->date)->format('d/m'),
            'total' => (float) $day->total,
        ])->values();

        $salesByHourChart = $salesByHour->map(fn ($hour) => [
            'label' => str_pad((string) $hour->hour, 2, '0', STR_PAD_LEFT).':00',
            'orders' => (int) $hour->orders,
        ])->values();

        $reportQuery = array_filter([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'payment_method' => $selectedPaymentMethod,
            'cashier' => $selectedCashier,
        ], fn ($value) => filled($value));
    @endphp

    <div
        class="system-page"
        data-reports-page
        data-reports-orders-url="{{ route('reports.data', $reportQuery) }}"
        data-sales-by-day='@json($salesByDayChart)'
        data-sales-by-hour='@json($salesByHourChart)'>
        <div class="space-y-6">
            {{-- Filtro de fechas --}}
            <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                <div class="p-6">
                    <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-[color:var(--app-ink)]">Fecha inicio</label>
                            <input type="date" name="start_date" value="{{ $startDate }}" 
                                   class="app-input rounded-2xl border-[color:var(--app-stroke)] focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.16)]">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-[color:var(--app-ink)]">Fecha fin</label>
                            <input type="date" name="end_date" value="{{ $endDate }}" 
                                   class="app-input rounded-2xl border-[color:var(--app-stroke)] focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.16)]">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-[color:var(--app-ink)]">Método de pago</label>
                            <select name="payment_method" class="app-input rounded-2xl border-[color:var(--app-stroke)] focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.16)]">
                                <option value="">Todos</option>
                                @foreach($paymentMethodLabels as $value => $label)
                                    <option value="{{ $value }}" @selected($selectedPaymentMethod === $value)>{{ $label }}</option>
                                @endforeach
                                <option value="unregistered" @selected($selectedPaymentMethod === 'unregistered')>No registrado</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-[color:var(--app-ink)]">Cajero</label>
                            <select name="cashier" class="app-input rounded-2xl border-[color:var(--app-stroke)] focus:border-[color:var(--app-brand)] focus:ring-[rgba(29,99,201,0.16)]">
                                <option value="">Todos</option>
                                @foreach($availableCashiers as $cashier)
                                    <option value="{{ $cashier->id }}" @selected((string) $selectedCashier === (string) $cashier->id)>{{ $cashier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="app-primary-btn gap-2">
                            <iconify-icon icon="mdi:filter-variant" class="text-lg"></iconify-icon>
                            Filtrar
                        </button>
                        <a href="{{ route('reports.index') }}" class="app-muted-btn gap-2">
                            <iconify-icon icon="mdi:refresh" class="text-lg"></iconify-icon>
                            Resetear
                        </a>
                        <a href="{{ route('reports.export-pdf', $reportQuery) }}" class="app-muted-btn gap-2">
                            <iconify-icon icon="mdi:file-pdf-box"></iconify-icon>
                            Exportar PDF
                        </a>
                        <a href="{{ route('reports.export-excel', $reportQuery) }}" class="app-muted-btn gap-2">
                            <iconify-icon icon="mdi:microsoft-excel"></iconify-icon>
                            Exportar Excel
                        </a>
                    </form>

                    <div class="mt-4 flex items-start gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-[color:var(--app-brand-soft)]/60 px-4 py-3 text-sm text-[color:var(--app-brand-deep)]">
                        <iconify-icon icon="mdi:calendar-sync-outline" class="mt-0.5 text-lg"></iconify-icon>
                        <div>
                            <p class="font-semibold">Comparación con período anterior</p>
                            <p class="mt-1 text-[color:var(--app-muted)]">
                                El rango actual {{ $startDate }} al {{ $endDate }} se compara contra {{ $previousStartDate }} al {{ $previousEndDate }}.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Métricas principales --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Ventas totales --}}
                <div class="app-stat-card overflow-hidden p-6 sm:rounded-[24px]">
                    <div class="app-stat-head">
                        <div class="text-sm font-medium text-[color:var(--app-muted)]">Ventas Totales</div>
                        <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:cash-multiple"></iconify-icon></span>
                        @if($revenueChange != 0)
                            <span class="rounded-full px-2 py-1 text-xs {{ $revenueChange > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $revenueChange > 0 ? '+' : '' }}{{ number_format($revenueChange, 1) }}%
                            </span>
                        @endif
                    </div>
                    <div class="text-3xl font-bold text-[color:var(--app-ink)]">S/ {{ number_format($totalRevenue, 2) }}</div>
                    <div class="mt-1 text-xs text-[color:var(--app-muted)]">Período seleccionado</div>
                </div>

                {{-- Total de órdenes --}}
                <div class="app-stat-card overflow-hidden p-6 sm:rounded-[24px]">
                    <div class="app-stat-head">
                        <div class="text-sm font-medium text-[color:var(--app-muted)]">Total de Órdenes</div>
                        <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:clipboard-list-outline"></iconify-icon></span>
                    </div>
                    <div class="text-3xl font-bold text-[color:var(--app-ink)]">{{ $totalOrders }}</div>
                    <div class="mt-1 text-xs text-[color:var(--app-muted)]">Órdenes completadas</div>
                </div>

                {{-- Ticket promedio --}}
                <div class="app-stat-card overflow-hidden p-6 sm:rounded-[24px]">
                    <div class="app-stat-head">
                        <div class="text-sm font-medium text-[color:var(--app-muted)]">Ticket Promedio</div>
                        <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:receipt-text-outline"></iconify-icon></span>
                    </div>
                    <div class="text-3xl font-bold text-[color:var(--app-ink)]">S/ {{ number_format($avgTicket, 2) }}</div>
                    <div class="mt-1 text-xs text-[color:var(--app-muted)]">Por orden</div>
                </div>

                {{-- Ventas de hoy --}}
                <div class="app-shell-panel-soft overflow-hidden border-2 p-6 sm:rounded-[24px]">
                    <div class="app-stat-head">
                        <div class="text-sm font-medium text-[color:var(--app-brand)]">Ventas Hoy</div>
                        <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:calendar-today-outline"></iconify-icon></span>
                    </div>
                    <div class="text-3xl font-bold text-[color:var(--app-brand-deep)]">S/ {{ number_format($todayRevenue, 2) }}</div>
                    <div class="mt-1 text-xs text-[color:var(--app-brand)]">{{ $todayOrders }} órdenes</div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="app-shell-panel overflow-hidden sm:rounded-[24px]">
                    <div class="p-6">
                        <div class="app-stat-head">
                            <div class="text-sm font-medium text-[color:var(--app-muted)]">Tiempo promedio de cobro</div>
                            <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:timer-cog-outline"></iconify-icon></span>
                        </div>
                        <div class="mt-2 text-3xl font-bold text-[color:var(--app-ink)]">{{ number_format($avgCollectionMinutes, 0) }} min</div>
                        <div class="mt-1 text-xs text-[color:var(--app-muted)]">Desde creación del pedido hasta marcarlo como pagado</div>
                    </div>
                </div>

                <div class="app-shell-panel overflow-hidden sm:rounded-[24px]">
                    <div class="p-6">
                        <div class="app-stat-head">
                            <div class="text-sm font-medium text-[color:var(--app-muted)]">Base temporal del reporte</div>
                            <span class="app-stat-icon" aria-hidden="true"><iconify-icon icon="mdi:clock-check-outline"></iconify-icon></span>
                        </div>
                        <div class="mt-2 text-lg font-semibold text-[color:var(--app-ink)]">Cobros registrados</div>
                        <div class="mt-1 text-xs text-[color:var(--app-muted)]">Las ventas del período ahora se calculan por hora de pago, no por hora de creación del pedido.</div>
                    </div>
                </div>
            </div>

            {{-- Gráfico de ventas por día --}}
            <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                <div class="p-6">
                    <h3 class="mb-4 text-lg font-semibold text-[color:var(--app-ink)]">Ventas por Día</h3>
                    @if($salesByDay->count() > 0)
                        <div class="reports-chart-shell">
                            <canvas id="salesChart"></canvas>
                        </div>
                    @else
                        <div class="py-12 text-center text-[color:var(--app-muted)]">
                            <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:chart-bar-off"></iconify-icon></span>
                            <p class="mt-2">No hay datos de ventas en este período</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Top productos --}}
                <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-semibold text-[color:var(--app-ink)]">Top 10 Productos</h3>
                        <div class="space-y-3">
                            @forelse($topProducts as $index => $product)
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-[color:var(--app-brand-soft)] text-sm font-bold text-[color:var(--app-brand-deep)]">
                                        {{ $index + 1 }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="truncate font-medium text-[color:var(--app-ink)]">{{ $product->name }}</div>
                                        <div class="text-sm text-[color:var(--app-muted)]">{{ $product->total_quantity }} unidades</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-semibold text-[color:var(--app-success)]">S/ {{ number_format($product->total_revenue, 2) }}</div>
                                    </div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-[color:var(--app-muted)]">No hay datos en este período</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-semibold text-[color:var(--app-ink)]">Top 10 Combos</h3>
                        <div class="space-y-3">
                            @forelse($topCombos as $index => $combo)
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-800">
                                        {{ $index + 1 }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-medium text-[color:var(--app-ink)]">{{ $combo->name }}</div>
                                        <div class="text-sm text-[color:var(--app-muted)]">{{ $combo->total_quantity }} combos vendidos</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="font-semibold text-[color:var(--app-success)]">S/ {{ number_format($combo->total_revenue, 2) }}</div>
                                    </div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-[color:var(--app-muted)]">No hay combos cobrados en este período</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Horarios pico --}}
                <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-semibold text-[color:var(--app-ink)]">Horarios Pico</h3>
                        @if($salesByHour->count() > 0)
                            <div class="reports-chart-shell">
                                <canvas id="hourlyChart"></canvas>
                            </div>
                        @else
                            <div class="py-12 text-center text-[color:var(--app-muted)]">
                                <span class="app-empty-icon" aria-hidden="true"><iconify-icon icon="mdi:clock-alert-outline"></iconify-icon></span>
                                <p class="mt-2">No hay datos de horarios en este período</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-semibold text-[color:var(--app-ink)]">Cobros por Método de Pago</h3>
                        <div class="space-y-3">
                            @forelse($paymentMethods as $method)
                                <div class="flex items-center justify-between gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-white/70 px-4 py-3">
                                    <div>
                                        <div class="font-medium text-[color:var(--app-ink)]">{{ $method->label }}</div>
                                        <div class="text-sm text-[color:var(--app-muted)]">{{ $method->total_orders }} cobros</div>
                                    </div>
                                    <div class="text-right font-semibold text-[color:var(--app-success)]">S/ {{ number_format($method->total_revenue, 2) }}</div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-[color:var(--app-muted)]">No hay métodos registrados en este período</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                    <div class="p-6">
                        <h3 class="mb-4 text-lg font-semibold text-[color:var(--app-ink)]">Cobros por Cajero</h3>
                        <div class="space-y-3">
                            @forelse($cashierPerformance as $cashier)
                                <div class="flex items-center justify-between gap-3 rounded-2xl border border-[color:var(--app-stroke)] bg-white/70 px-4 py-3">
                                    <div>
                                        <div class="font-medium text-[color:var(--app-ink)]">{{ $cashier->name }}</div>
                                        <div class="text-sm text-[color:var(--app-muted)]">{{ $cashier->total_orders }} cobros cerrados</div>
                                    </div>
                                    <div class="text-right font-semibold text-[color:var(--app-success)]">S/ {{ number_format($cashier->total_revenue, 2) }}</div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-[color:var(--app-muted)]">No hay cajeros registrados en este período</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-shell-panel overflow-hidden sm:rounded-[28px]">
                <div class="p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-[color:var(--app-ink)]">Cobros del período</h3>
                            <p class="mt-1 text-sm text-[color:var(--app-muted)]">Listado filtrado de órdenes cerradas, con hora de pedido, hora de cobro, método y cajero.</p>
                        </div>
                        <span class="app-badge app-badge-brand">{{ $paidOrders->count() }} registros</span>
                    </div>

                    <div class="mt-5 overflow-x-auto">
                        <table id="paid-orders-table" class="min-w-full text-sm">
                            <thead>
                                <tr>
                                    <th>Orden</th>
                                    <th>Mesa</th>
                                    <th>Pedido</th>
                                    <th>Cobro</th>
                                    <th>Método</th>
                                    <th>Cajero</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <p class="mt-4 text-xs text-[color:var(--app-muted)]">
                        La tabla permite búsqueda, ordenamiento y cantidad por página al estilo DataTables. Las exportaciones respetan los filtros superiores del reporte; la búsqueda interactiva de esta tabla solo afecta la vista en pantalla.
                    </p>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>