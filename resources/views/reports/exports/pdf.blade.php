<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Cobros</title>
    <style>
        @page { margin: 16px 18px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; }
        h1, h2, h3, h4, p { margin: 0; }
        .muted { color: #64748b; }
        .page { width: 100%; }
        .cover {
            background: #0f3b82;
            color: #ffffff;
            padding: 20px 22px;
            border-radius: 14px;
            margin-bottom: 12px;
        }
        .cover h1 { font-size: 24px; margin-bottom: 6px; }
        .cover p { font-size: 11px; color: #dbeafe; line-height: 1.45; }
        .cover-kicker {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            margin-bottom: 8px;
            color: #bfdbfe;
        }
        .filters {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 12px;
        }
        .filters td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            background: #f8fafc;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            margin-top: 14px;
            margin-bottom: 8px;
            color: #0f3b82;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .cards {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin: 0 -8px 10px -8px;
        }
        .card {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #ffffff;
            vertical-align: top;
        }
        .card-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
        }
        .card-value {
            margin-top: 6px;
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
        }
        .card-note {
            margin-top: 4px;
            font-size: 10px;
            color: #64748b;
            line-height: 1.4;
        }
        .two-col {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px;
            margin: 0 -10px;
        }
        .panel {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #ffffff;
            vertical-align: top;
        }
        .panel h3 {
            font-size: 11px;
            margin-bottom: 8px;
            color: #0f172a;
        }
        .panel-note {
            font-size: 10px;
            color: #64748b;
            margin-bottom: 8px;
            line-height: 1.4;
        }
        .list-table,
        .detail-table,
        .chart-table {
            width: 100%;
            border-collapse: collapse;
        }
        .list-table th,
        .list-table td,
        .detail-table th,
        .detail-table td {
            border: 1px solid #dbe4ee;
            padding: 6px 7px;
        }
        .list-table th,
        .detail-table th {
            background: #eff6ff;
            color: #1e3a8a;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .detail-table td,
        .list-table td {
            font-size: 10px;
        }
        .chart-table td {
            padding: 5px 0;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }
        .chart-label {
            width: 17%;
            font-size: 9px;
            color: #334155;
        }
        .chart-value {
            width: 16%;
            text-align: right;
            font-size: 9px;
            color: #334155;
        }
        .bar-track {
            height: 10px;
            background: #dbeafe;
            border-radius: 999px;
            overflow: hidden;
        }
        .bar-fill {
            height: 10px;
            background: #2563eb;
            border-radius: 999px;
        }
        .insight-box,
        .alert-box {
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 12px;
            background: #ffffff;
            margin-bottom: 8px;
        }
        .insight-number,
        .alert-number {
            font-size: 9px;
            font-weight: bold;
            color: #2563eb;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 4px;
        }
        .alert-number { color: #b45309; }
        .page-break { page-break-before: always; }
        .right { text-align: right; }
        .center { text-align: center; }
        .trend-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .trend-positive {
            background: #dcfce7;
            color: #166534;
        }
        .trend-negative {
            background: #fee2e2;
            color: #991b1b;
        }
        .trend-neutral {
            background: #fef3c7;
            color: #92400e;
        }
        .footer-note {
            margin-top: 10px;
            font-size: 9px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="cover">
            <div class="cover-kicker">Control gerencial de caja</div>
            <h1>Reporte Ejecutivo de Cobros</h1>
            <p>{{ $restaurant->name }}</p>
            <p>Resumen ejecutivo del periodo con conclusiones automaticas, comparativos visuales y detalle operativo para toma de decisiones.</p>
        </div>

        <table class="filters">
            <tr>
                <td><strong>Periodo</strong><br>{{ $startDate }} al {{ $endDate }}</td>
                <td><strong>Metodo filtrado</strong><br>{{ $selectedPaymentLabel }}</td>
                <td><strong>Cajero filtrado</strong><br>{{ $selectedCashierLabel }}</td>
                <td><strong>Generado</strong><br>{{ $reportGeneratedAt->format('d/m/Y H:i') }}</td>
            </tr>
        </table>

        <div class="section-title">Resumen Ejecutivo</div>
        <table class="cards">
            <tr>
                <td class="card" width="25%">
                    <div class="card-label">Ventas Totales</div>
                    <div class="card-value">S/ {{ number_format($totalRevenue, 2) }}</div>
                    <div class="card-note">Ingresos efectivamente cobrados dentro del periodo analizado.</div>
                </td>
                <td class="card" width="25%">
                    <div class="card-label">Cobros Cerrados</div>
                    <div class="card-value">{{ $totalOrders }}</div>
                    <div class="card-note">Ordenes con pago registrado y cierre confirmado en caja.</div>
                </td>
                <td class="card" width="25%">
                    <div class="card-label">Ticket Promedio</div>
                    <div class="card-value">S/ {{ number_format($avgTicket, 2) }}</div>
                    <div class="card-note">Valor medio por cuenta cobrada durante el periodo.</div>
                </td>
                <td class="card" width="25%">
                    <div class="card-label">Tiempo Promedio</div>
                    <div class="card-value">{{ number_format($avgCollectionMinutes, 0) }} min</div>
                    <div class="card-note">Tiempo transcurrido desde el pedido hasta el pago.</div>
                </td>
            </tr>
        </table>

        <div class="section-title">Comparacion con Periodo Anterior</div>
        <table class="list-table">
            <thead>
                <tr>
                    <th>Indicador</th>
                    <th>Periodo actual</th>
                    <th>Periodo anterior</th>
                    <th class="right">Variacion</th>
                    <th class="center">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($comparisonSummary as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td>{{ $item['current'] }}</td>
                        <td>{{ $item['previous'] }}</td>
                        <td class="right">{{ $item['change'] >= 0 ? '+' : '' }}{{ number_format($item['change'], 1) }}%</td>
                        <td class="center">
                            <span class="trend-pill trend-{{ $item['trend']['tone'] }}">{{ $item['trend']['label'] }}</span>
                        </td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="5" class="muted">Periodo anterior comparado: {{ $previousStartDate }} al {{ $previousEndDate }}</td>
                </tr>
            </tbody>
        </table>

        <div class="section-title">Indicadores de Valor</div>
        <table class="cards">
            <tr>
                <td class="card" width="25%">
                    <div class="card-label">Metodo Lider</div>
                    <div class="card-value">{{ $bestMethod?->label ?? 'Sin datos' }}</div>
                    <div class="card-note">{{ $bestMethod ? $bestMethod->total_orders.' cobros · S/ '.number_format($bestMethod->total_revenue, 2) : 'No hay suficientes datos.' }}</div>
                </td>
                <td class="card" width="25%">
                    <div class="card-label">Cajero Lider</div>
                    <div class="card-value">{{ $bestCashier?->name ?? 'Sin datos' }}</div>
                    <div class="card-note">{{ $bestCashier ? $bestCashier->total_orders.' cobros · S/ '.number_format($bestCashier->total_revenue, 2) : 'No hay suficientes datos.' }}</div>
                </td>
                <td class="card" width="25%">
                    <div class="card-label">Producto Lider</div>
                    <div class="card-value" style="font-size: 15px;">{{ $bestProduct?->name ?? 'Sin datos' }}</div>
                    <div class="card-note">{{ $bestProduct ? $bestProduct->total_quantity.' uds · S/ '.number_format($bestProduct->total_revenue, 2) : 'No hay suficientes datos.' }}</div>
                </td>
                <td class="card" width="25%">
                    <div class="card-label">Hora Pico</div>
                    <div class="card-value">{{ $peakHour ? str_pad((string) $peakHour->hour, 2, '0', STR_PAD_LEFT).':00' : '--:--' }}</div>
                    <div class="card-note">{{ $peakHour ? $peakHour->orders.' cobros · S/ '.number_format($peakHour->revenue, 2) : 'No hay suficientes datos.' }}</div>
                </td>
            </tr>
        </table>

        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Grafico rapido por dia</h3>
                    <p class="panel-note">Lectura visual de los dias con mayor caja en el rango evaluado.</p>
                    <table class="chart-table">
                        @forelse($dailyRevenueChart as $row)
                            <tr>
                                <td class="chart-label">{{ $row['label'] }}</td>
                                <td>
                                    <div class="bar-track">
                                        <div class="bar-fill" style="width: {{ $row['width'] }}%;"></div>
                                    </div>
                                </td>
                                <td class="chart-value">S/ {{ number_format($row['value'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                        @endforelse
                    </table>
                </td>
                <td class="panel" width="50%">
                    <h3>Grafico rapido por hora</h3>
                    <p class="panel-note">Sirve para prever los tramos de mayor presion operativa en caja.</p>
                    <table class="chart-table">
                        @forelse($hourlyOrdersChart as $row)
                            <tr>
                                <td class="chart-label">{{ $row['label'] }}</td>
                                <td>
                                    <div class="bar-track">
                                        <div class="bar-fill" style="width: {{ $row['width'] }}%; background: #0f766e;"></div>
                                    </div>
                                </td>
                                <td class="chart-value">{{ number_format($row['value'], 0) }} cobros</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                        @endforelse
                    </table>
                </td>
            </tr>
        </table>

        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Conclusiones automaticas</h3>
                    <p class="panel-note">Hallazgos generados automaticamente desde la data del periodo.</p>
                    @forelse($autoInsights as $index => $insight)
                        <div class="insight-box">
                            <div class="insight-number">Insight {{ $index + 1 }}</div>
                            <div>{{ $insight }}</div>
                        </div>
                    @empty
                        <div class="insight-box muted">No hay suficientes datos para generar conclusiones.</div>
                    @endforelse
                </td>
                <td class="panel" width="50%">
                    <h3>Senales operativas</h3>
                    <p class="panel-note">Alertas y controles utiles para accion rapida del negocio.</p>
                    @forelse($operationalAlerts as $index => $alert)
                        <div class="alert-box">
                            <div class="alert-number">Control {{ $index + 1 }}</div>
                            <div>{{ $alert }}</div>
                        </div>
                    @empty
                        <div class="alert-box muted">No hay alertas relevantes en el periodo.</div>
                    @endforelse
                </td>
            </tr>
        </table>

        <div class="section-title">Ranking de Dias</div>
        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Dias fuertes</h3>
                    <p class="panel-note">Jornadas con mayor ingreso efectivo para replicar patrones comerciales.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Dia</th>
                                <th class="center">Cobros</th>
                                <th class="right">Ingreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($strongestDays as $day)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($day->date)->format('d/m/Y') }}</td>
                                    <td class="center">{{ $day->orders }}</td>
                                    <td class="right">S/ {{ number_format($day->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td class="panel" width="50%">
                    <h3>Dias debiles</h3>
                    <p class="panel-note">Jornadas con menor ingreso para revisar promociones, turnos o aforo.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Dia</th>
                                <th class="center">Cobros</th>
                                <th class="right">Ingreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($weakestDays as $day)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($day->date)->format('d/m/Y') }}</td>
                                    <td class="center">{{ $day->orders }}</td>
                                    <td class="right">S/ {{ number_format($day->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <div class="footer-note">Pagina 1: resumen ejecutivo y lectura automatica del negocio.</div>
    </div>

    <div class="page page-break">
        <div class="cover" style="padding: 14px 18px; margin-bottom: 10px;">
            <div class="cover-kicker">Detalle operativo</div>
            <h1 style="font-size: 19px;">Analitica detallada del periodo</h1>
            <p>Desglose por metodo, cajero, productos, mesas y listado completo de cobros.</p>
        </div>

        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Cobros por Metodo de Pago</h3>
                    <p class="panel-note">Permite entender por donde entra el dinero y cuales flujos conviene fortalecer.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Metodo</th>
                                <th class="center">Cobros</th>
                                <th class="right">Total</th>
                                <th class="right">Participacion</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paymentMethods as $method)
                                <tr>
                                    <td>{{ $method->label }}</td>
                                    <td class="center">{{ $method->total_orders }}</td>
                                    <td class="right">S/ {{ number_format($method->total_revenue, 2) }}</td>
                                    <td class="right">{{ $totalRevenue > 0 ? number_format(($method->total_revenue / $totalRevenue) * 100, 1) : '0.0' }}%</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td class="panel" width="50%">
                    <h3>Rendimiento por Cajero</h3>
                    <p class="panel-note">Ayuda a revisar distribucion operativa, cierres por usuario y productividad en caja.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Cajero</th>
                                <th class="center">Cobros</th>
                                <th class="right">Total</th>
                                <th class="right">Promedio</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($cashierPerformance as $cashier)
                                <tr>
                                    <td>{{ $cashier->name }}</td>
                                    <td class="center">{{ $cashier->total_orders }}</td>
                                    <td class="right">S/ {{ number_format($cashier->total_revenue, 2) }}</td>
                                    <td class="right">S/ {{ $cashier->total_orders > 0 ? number_format($cashier->total_revenue / $cashier->total_orders, 2) : '0.00' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Productos con Mayor Impacto</h3>
                    <p class="panel-note">Identifica que productos sostienen el volumen comercial del periodo.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th class="center">Unid.</th>
                                <th class="right">Ingreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topProducts as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td class="center">{{ $product->total_quantity }}</td>
                                    <td class="right">S/ {{ number_format($product->total_revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td class="panel" width="50%">
                    <h3>Combos con Mayor Impacto</h3>
                    <p class="panel-note">Resume que packs cerrados sostienen mayor volumen e ingreso.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Combo</th>
                                <th class="center">Unid.</th>
                                <th class="right">Ingreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topCombos as $combo)
                                <tr>
                                    <td>{{ $combo->name }}</td>
                                    <td class="center">{{ $combo->total_quantity }}</td>
                                    <td class="right">S/ {{ number_format($combo->total_revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Mesas Mas Rentables</h3>
                    <p class="panel-note">Permite detectar las mesas o zonas con mejor retorno de caja.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Mesa</th>
                                <th class="center">Ordenes</th>
                                <th class="right">Ingreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topTables as $table)
                                <tr>
                                    <td>{{ $table->number }}</td>
                                    <td class="center">{{ $table->total_orders }}</td>
                                    <td class="right">S/ {{ number_format($table->total_revenue, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
                <td class="panel" width="50%">
                    <h3>Comparativo Producto vs Combo</h3>
                    <p class="panel-note">Mide si el volumen se concentra más en líneas sueltas o en packs cerrados.</p>
                    <table class="list-table">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th class="center">Unid.</th>
                                <th class="right">Ingreso</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Productos</td>
                                <td class="center">{{ $topProducts->sum('total_quantity') }}</td>
                                <td class="right">S/ {{ number_format($topProducts->sum('total_revenue'), 2) }}</td>
                            </tr>
                            <tr>
                                <td>Combos</td>
                                <td class="center">{{ $topCombos->sum('total_quantity') }}</td>
                                <td class="right">S/ {{ number_format($topCombos->sum('total_revenue'), 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <div class="section-title">Comparativos Visuales</div>
        <table class="two-col">
            <tr>
                <td class="panel" width="50%">
                    <h3>Participacion por metodo</h3>
                    <table class="chart-table">
                        @forelse($paymentMethodChart as $row)
                            <tr>
                                <td class="chart-label">{{ $row['label'] }}</td>
                                <td>
                                    <div class="bar-track">
                                        <div class="bar-fill" style="width: {{ $row['width'] }}%; background: #1d4ed8;"></div>
                                    </div>
                                </td>
                                <td class="chart-value">S/ {{ number_format($row['value'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                        @endforelse
                    </table>
                </td>
                <td class="panel" width="50%">
                    <h3>Participacion por cajero</h3>
                    <table class="chart-table">
                        @forelse($cashierChart as $row)
                            <tr>
                                <td class="chart-label">{{ $row['label'] }}</td>
                                <td>
                                    <div class="bar-track">
                                        <div class="bar-fill" style="width: {{ $row['width'] }}%; background: #7c3aed;"></div>
                                    </div>
                                </td>
                                <td class="chart-value">S/ {{ number_format($row['value'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="center muted">Sin datos</td></tr>
                        @endforelse
                    </table>
                </td>
            </tr>
        </table>

        <div class="section-title">Lectura Operativa del Periodo</div>
        <table class="filters">
            <tr>
                <td><strong>Mejor dia</strong><br>{{ $bestDay ? \Carbon\Carbon::parse($bestDay->date)->format('d/m/Y') : 'Sin datos' }}</td>
                <td><strong>Ingreso del mejor dia</strong><br>{{ $bestDay ? 'S/ '.number_format($bestDay->total, 2) : 'Sin datos' }}</td>
                <td><strong>Ordenes de ese dia</strong><br>{{ $bestDay?->orders ?? 'Sin datos' }}</td>
                <td><strong>Mesa lider</strong><br>{{ $bestTable?->number ?? 'Sin datos' }}</td>
                <td><strong>Pendientes hoy</strong><br>{{ $pendingOrders }}</td>
            </tr>
        </table>

        <div class="section-title">Detalle de Cobros</div>
        <table class="detail-table">
            <thead>
                <tr>
                    <th>Orden</th>
                    <th>Mesa</th>
                    <th>Pedido</th>
                    <th>Cobro</th>
                    <th>Metodo</th>
                    <th>Cajero</th>
                    <th class="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($paidOrders as $order)
                    <tr>
                        <td>{{ $order->order_number }}</td>
                        <td>{{ $order->table?->number ?? 'Sin mesa' }}</td>
                        <td>{{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                        <td>{{ optional($order->paid_at)?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '--' }}</td>
                        <td>{{ $order->payment_method_label ?? 'No registrado' }}</td>
                        <td>{{ $order->collectedBy?->name ?? 'Sin cajero' }}</td>
                        <td class="right">S/ {{ number_format($order->total, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="center muted">No hay cobros que coincidan con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer-note">Reporte generado automaticamente por Cartify para seguimiento operativo del negocio.</div>
    </div>
</body>
</html>