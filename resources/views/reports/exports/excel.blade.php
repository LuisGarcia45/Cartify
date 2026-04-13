<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    <table border="1">
        <tr>
            <td colspan="8"><strong>Reporte Ejecutivo de Cobros - {{ $restaurant->name }}</strong></td>
        </tr>
        <tr>
            <td colspan="8">Periodo: {{ $startDate }} al {{ $endDate }}</td>
        </tr>
        <tr>
            <td colspan="8">Metodo filtrado: {{ $selectedPaymentLabel }} | Cajero filtrado: {{ $selectedCashierLabel }} | Generado: {{ $reportGeneratedAt->format('d/m/Y H:i') }}</td>
        </tr>
        <tr><td colspan="8"></td></tr>

        <tr>
            <td colspan="8"><strong>Hoja 1 - Resumen Ejecutivo</strong></td>
        </tr>
        <tr>
            <td><strong>Ventas totales</strong></td>
            <td><strong>Cobros cerrados</strong></td>
            <td><strong>Ticket promedio</strong></td>
            <td><strong>Tiempo promedio</strong></td>
            <td><strong>Metodo lider</strong></td>
            <td><strong>Cajero lider</strong></td>
            <td><strong>Producto lider</strong></td>
            <td><strong>Hora pico</strong></td>
        </tr>
        <tr>
            <td>S/ {{ number_format($totalRevenue, 2) }}</td>
            <td>{{ $totalOrders }}</td>
            <td>S/ {{ number_format($avgTicket, 2) }}</td>
            <td>{{ number_format($avgCollectionMinutes, 0) }} min</td>
            <td>{{ $bestMethod?->label ?? 'Sin datos' }}</td>
            <td>{{ $bestCashier?->name ?? 'Sin datos' }}</td>
            <td>{{ $bestProduct?->name ?? 'Sin datos' }}</td>
            <td>{{ $peakHour ? str_pad((string) $peakHour->hour, 2, '0', STR_PAD_LEFT).':00' : '--:--' }}</td>
        </tr>

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="8"><strong>Comparacion contra periodo anterior</strong></td>
        </tr>
        <tr>
            <td><strong>Indicador</strong></td>
            <td><strong>Actual</strong></td>
            <td><strong>Anterior</strong></td>
            <td><strong>Variacion</strong></td>
            <td><strong>Estado</strong></td>
            <td colspan="3">Periodo anterior: {{ $previousStartDate }} al {{ $previousEndDate }}</td>
        </tr>
        @foreach($comparisonSummary as $item)
            <tr>
                <td>{{ $item['label'] }}</td>
                <td>{{ $item['current'] }}</td>
                <td>{{ $item['previous'] }}</td>
                <td>{{ $item['change'] >= 0 ? '+' : '' }}{{ number_format($item['change'], 1) }}%</td>
                <td>
                    @if($item['trend']['tone'] === 'positive')
                        VERDE · {{ strtoupper($item['trend']['label']) }}
                    @elseif($item['trend']['tone'] === 'negative')
                        ROJO · {{ strtoupper($item['trend']['label']) }}
                    @else
                        AMARILLO · {{ strtoupper($item['trend']['label']) }}
                    @endif
                </td>
                <td colspan="3"></td>
            </tr>
        @endforeach

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="8"><strong>Conclusiones automaticas</strong></td>
        </tr>
        @forelse($autoInsights as $index => $insight)
            <tr>
                <td colspan="8">{{ $index + 1 }}. {{ $insight }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8">No hay suficientes datos para generar conclusiones automaticas.</td>
            </tr>
        @endforelse

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="8"><strong>Senales operativas</strong></td>
        </tr>
        @forelse($operationalAlerts as $index => $alert)
            <tr>
                <td colspan="8">{{ $index + 1 }}. {{ $alert }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8">No hay alertas relevantes para el periodo.</td>
            </tr>
        @endforelse

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="4"><strong>Visual por dia</strong></td>
            <td colspan="4"><strong>Visual por hora</strong></td>
        </tr>
        <tr>
            <td><strong>Dia</strong></td>
            <td><strong>Indice relativo</strong></td>
            <td><strong>Total</strong></td>
            <td></td>
            <td><strong>Hora</strong></td>
            <td><strong>Indice relativo</strong></td>
            <td><strong>Cobros</strong></td>
            <td></td>
        </tr>
        @php
            $maxVisualRows = max(count($dailyRevenueChart), count($hourlyOrdersChart));
        @endphp
        @for($index = 0; $index < $maxVisualRows; $index++)
            <tr>
                <td>{{ $dailyRevenueChart[$index]['label'] ?? '' }}</td>
                <td>{{ $dailyRevenueChart[$index]['relative_percentage'] ?? '' }}</td>
                <td>{{ isset($dailyRevenueChart[$index]) ? 'S/ '.number_format($dailyRevenueChart[$index]['value'], 2) : '' }}</td>
                <td></td>
                <td>{{ $hourlyOrdersChart[$index]['label'] ?? '' }}</td>
                <td>{{ $hourlyOrdersChart[$index]['relative_percentage'] ?? '' }}</td>
                <td>{{ isset($hourlyOrdersChart[$index]) ? number_format($hourlyOrdersChart[$index]['value'], 0).' cobros' : '' }}</td>
                <td></td>
            </tr>
        @endfor

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="4"><strong>Ranking de dias fuertes</strong></td>
            <td colspan="4"><strong>Ranking de dias debiles</strong></td>
        </tr>
        <tr>
            <td><strong>Dia</strong></td>
            <td><strong>Ingreso</strong></td>
            <td><strong>Cobros</strong></td>
            <td></td>
            <td><strong>Dia</strong></td>
            <td><strong>Ingreso</strong></td>
            <td><strong>Cobros</strong></td>
            <td></td>
        </tr>
        @php
            $maxRankRows = max($strongestDays->count(), $weakestDays->count());
        @endphp
        @for($index = 0; $index < $maxRankRows; $index++)
            <tr>
                <td>{{ isset($strongestDays[$index]) ? \Carbon\Carbon::parse($strongestDays[$index]->date)->format('d/m/Y') : '' }}</td>
                <td>{{ isset($strongestDays[$index]) ? 'S/ '.number_format($strongestDays[$index]->total, 2) : '' }}</td>
                <td>{{ $strongestDays[$index]->orders ?? '' }}</td>
                <td></td>
                <td>{{ isset($weakestDays[$index]) ? \Carbon\Carbon::parse($weakestDays[$index]->date)->format('d/m/Y') : '' }}</td>
                <td>{{ isset($weakestDays[$index]) ? 'S/ '.number_format($weakestDays[$index]->total, 2) : '' }}</td>
                <td>{{ $weakestDays[$index]->orders ?? '' }}</td>
                <td></td>
            </tr>
        @endfor

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="8"><strong>Hoja 2 - Detalle Operativo</strong></td>
        </tr>

        <tr>
            <td colspan="4"><strong>Participacion por metodo</strong></td>
            <td colspan="4"><strong>Participacion por cajero</strong></td>
        </tr>
        <tr>
            <td><strong>Metodo</strong></td>
            <td><strong>Indice relativo</strong></td>
            <td><strong>Total</strong></td>
            <td><strong>Cobros</strong></td>
            <td><strong>Cajero</strong></td>
            <td><strong>Indice relativo</strong></td>
            <td><strong>Total</strong></td>
            <td><strong>Cobros</strong></td>
        </tr>
        @php
            $maxCompareRows = max(count($paymentMethodChart), count($cashierChart));
        @endphp
        @for($index = 0; $index < $maxCompareRows; $index++)
            <tr>
                <td>{{ $paymentMethods[$index]->label ?? '' }}</td>
                <td>{{ $paymentMethodChart[$index]['relative_percentage'] ?? '' }}</td>
                <td>{{ isset($paymentMethods[$index]) ? 'S/ '.number_format($paymentMethods[$index]->total_revenue, 2) : '' }}</td>
                <td>{{ $paymentMethods[$index]->total_orders ?? '' }}</td>
                <td>{{ $cashierPerformance[$index]->name ?? '' }}</td>
                <td>{{ $cashierChart[$index]['relative_percentage'] ?? '' }}</td>
                <td>{{ isset($cashierPerformance[$index]) ? 'S/ '.number_format($cashierPerformance[$index]->total_revenue, 2) : '' }}</td>
                <td>{{ $cashierPerformance[$index]->total_orders ?? '' }}</td>
            </tr>
        @endfor

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="4"><strong>Productos con mayor impacto</strong></td>
            <td colspan="4"><strong>Mesas mas rentables</strong></td>
        </tr>
        <tr>
            <td><strong>Producto</strong></td>
            <td><strong>Unidades</strong></td>
            <td><strong>Ingreso</strong></td>
            <td></td>
            <td><strong>Mesa</strong></td>
            <td><strong>Ordenes</strong></td>
            <td><strong>Ingreso</strong></td>
            <td></td>
        </tr>
        @php
            $maxTopRows = max($topProducts->count(), $topTables->count());
        @endphp
        @for($index = 0; $index < $maxTopRows; $index++)
            <tr>
                <td>{{ $topProducts[$index]->name ?? '' }}</td>
                <td>{{ $topProducts[$index]->total_quantity ?? '' }}</td>
                <td>{{ isset($topProducts[$index]) ? 'S/ '.number_format($topProducts[$index]->total_revenue, 2) : '' }}</td>
                <td></td>
                <td>{{ $topTables[$index]->number ?? '' }}</td>
                <td>{{ $topTables[$index]->total_orders ?? '' }}</td>
                <td>{{ isset($topTables[$index]) ? 'S/ '.number_format($topTables[$index]->total_revenue, 2) : '' }}</td>
                <td></td>
            </tr>
        @endfor

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="4"><strong>Combos con mayor impacto</strong></td>
            <td colspan="4"><strong>Resumen productos vs combos</strong></td>
        </tr>
        <tr>
            <td><strong>Combo</strong></td>
            <td><strong>Unidades</strong></td>
            <td><strong>Ingreso</strong></td>
            <td></td>
            <td><strong>Tipo</strong></td>
            <td><strong>Unidades</strong></td>
            <td><strong>Ingreso</strong></td>
            <td></td>
        </tr>
        @php
            $maxComboRows = max($topCombos->count(), 2);
            $mixSummary = collect([
                (object) ['label' => 'Productos', 'quantity' => $topProducts->sum('total_quantity'), 'revenue' => $topProducts->sum('total_revenue')],
                (object) ['label' => 'Combos', 'quantity' => $topCombos->sum('total_quantity'), 'revenue' => $topCombos->sum('total_revenue')],
            ]);
        @endphp
        @for($index = 0; $index < $maxComboRows; $index++)
            <tr>
                <td>{{ $topCombos[$index]->name ?? '' }}</td>
                <td>{{ $topCombos[$index]->total_quantity ?? '' }}</td>
                <td>{{ isset($topCombos[$index]) ? 'S/ '.number_format($topCombos[$index]->total_revenue, 2) : '' }}</td>
                <td></td>
                <td>{{ $mixSummary[$index]->label ?? '' }}</td>
                <td>{{ $mixSummary[$index]->quantity ?? '' }}</td>
                <td>{{ isset($mixSummary[$index]) ? 'S/ '.number_format($mixSummary[$index]->revenue, 2) : '' }}</td>
                <td></td>
            </tr>
        @endfor

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="8"><strong>Lectura operativa del periodo</strong></td>
        </tr>
        <tr>
            <td><strong>Mejor dia</strong></td>
            <td>{{ $bestDay ? \Carbon\Carbon::parse($bestDay->date)->format('d/m/Y') : 'Sin datos' }}</td>
            <td><strong>Ingreso del mejor dia</strong></td>
            <td>{{ $bestDay ? 'S/ '.number_format($bestDay->total, 2) : 'Sin datos' }}</td>
            <td><strong>Ordenes de ese dia</strong></td>
            <td>{{ $bestDay?->orders ?? 'Sin datos' }}</td>
            <td><strong>Pendientes hoy</strong></td>
            <td>{{ $pendingOrders }}</td>
        </tr>

        <tr><td colspan="8"></td></tr>
        <tr>
            <td colspan="8"><strong>Detalle de cobros</strong></td>
        </tr>
        <tr>
            <th>Orden</th>
            <th>Mesa</th>
            <th>Pedido</th>
            <th>Cobro</th>
            <th>Metodo</th>
            <th>Cajero</th>
            <th>Total</th>
            <th>Observacion</th>
        </tr>
        @forelse($paidOrders as $order)
            <tr>
                <td>{{ $order->order_number }}</td>
                <td>{{ $order->table?->number ?? 'Sin mesa' }}</td>
                <td>{{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                <td>{{ optional($order->paid_at)?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '--' }}</td>
                <td>{{ $order->payment_method_label ?? 'No registrado' }}</td>
                <td>{{ $order->collectedBy?->name ?? 'Sin cajero' }}</td>
                <td>S/ {{ number_format($order->total, 2) }}</td>
                <td>{{ $order->paid_at ? 'Cobro cerrado' : 'Sin cierre' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8">No hay cobros que coincidan con los filtros seleccionados.</td>
            </tr>
        @endforelse
    </table>
</body>
</html>