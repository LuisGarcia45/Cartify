<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    private const PAYMENT_METHOD_UNREGISTERED = 'unregistered';

    private ?bool $hasOrderItemNameColumn = null;

    /**
     * Mostrar los reportes de ventas
     */
    public function index(Request $request)
    {
        return view('reports.index', $this->buildReportData($request));
    }

    /**
     * Fuente server-side para la tabla de cobros.
     */
    public function data(Request $request): JsonResponse
    {
        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));
        $paymentMethodFilter = $this->normalizePaymentMethodFilter($request->get('payment_method'));
        $cashierFilter = $this->normalizeCashierFilter($request->get('cashier'));

        $start = Carbon::parse($startDate, config('app.timezone'))->startOfDay();
        $end = Carbon::parse($endDate, config('app.timezone'))->endOfDay();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $restaurantId = Auth::user()->restaurant->id;
        $recordsTotal = $this->basePaidOrdersQuery($restaurantId, $start->copy()->utc(), $end->copy()->utc(), $paymentMethodFilter, $cashierFilter)->count();

        $query = $this->basePaidOrdersQuery($restaurantId, $start->copy()->utc(), $end->copy()->utc(), $paymentMethodFilter, $cashierFilter)
            ->leftJoin('tables', 'orders.table_id', '=', 'tables.id')
            ->leftJoin('users as cashiers', 'orders.collected_by_user_id', '=', 'cashiers.id')
            ->selectRaw('orders.id, orders.order_number, orders.created_at, orders.paid_at, orders.total, orders.payment_method, tables.number as table_number, cashiers.name as cashier_name');

        $keyword = trim((string) ($request->input('table_search') ?: data_get($request->input('search'), 'value', '')));
        $normalizedKeyword = strtolower($keyword);

        if ($keyword !== '') {
            $matchingPaymentMethods = collect(Order::PAYMENT_METHODS)
                ->filter(fn (string $label, string $value) => str_contains(strtolower($label), $normalizedKeyword) || str_contains(strtolower($value), $normalizedKeyword))
                ->keys()
                ->all();

            $query->where(function (Builder $searchQuery) use ($keyword, $normalizedKeyword, $matchingPaymentMethods) {
                $searchQuery
                    ->whereRaw('LOWER(orders.order_number) LIKE ?', ["%{$normalizedKeyword}%"])
                    ->orWhere('tables.number', 'like', "%{$keyword}%")
                    ->orWhereRaw('LOWER(cashiers.name) LIKE ?', ["%{$normalizedKeyword}%"])
                    ->orWhereRaw('LOWER(orders.payment_method) LIKE ?', ["%{$normalizedKeyword}%"]);

                if ($matchingPaymentMethods !== []) {
                    $searchQuery->orWhereIn('orders.payment_method', $matchingPaymentMethods);
                }
            });
        }

        $recordsFiltered = (clone $query)->count('orders.id');

        $orderableColumns = [
            0 => 'orders.order_number',
            1 => 'tables.number',
            2 => 'orders.created_at',
            3 => 'orders.paid_at',
            4 => 'orders.payment_method',
            5 => 'cashiers.name',
            6 => 'orders.total',
        ];

        $orderColumnIndex = (int) data_get($request->input('order'), '0.column', 3);
        $orderDirection = strtolower((string) data_get($request->input('order'), '0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderColumn = $orderableColumns[$orderColumnIndex] ?? 'orders.paid_at';

        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;
        $startOffset = max((int) $request->input('start', 0), 0);

        $rows = $query
            ->orderBy($orderColumn, $orderDirection)
            ->offset($startOffset)
            ->limit($length)
            ->get()
            ->map(fn ($row) => [
                'order_number' => $row->order_number,
                'table_number' => $row->table_number ?: 'Sin mesa',
                'created_at' => Carbon::parse($row->created_at)->timezone(config('app.timezone'))->format('d/m H:i'),
                'paid_at' => $row->paid_at ? Carbon::parse($row->paid_at)->timezone(config('app.timezone'))->format('d/m H:i') : '--',
                'payment_method' => Order::PAYMENT_METHODS[$row->payment_method] ?? 'No registrado',
                'cashier_name' => $row->cashier_name ?: 'Sin cajero',
                'total' => 'S/ '.number_format((float) $row->total, 2),
            ])
            ->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }

    /**
     * Exportar reporte a Excel
     */
    public function exportExcel(Request $request)
    {
        $report = $this->buildReportData($request);
        $filename = 'reporte-cobros-'.now()->format('Ymd-His').'.xls';

        return new StreamedResponse(function () use ($report) {
            echo view('reports.exports.excel', $report)->render();
        }, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Exportar reporte a PDF
     */
    public function exportPdf(Request $request)
    {
        $report = $this->buildReportData($request);
        $pdf = Pdf::loadView('reports.exports.pdf', $report)->setPaper('a4', 'landscape');

        return $pdf->download('reporte-cobros-'.now()->format('Ymd-His').'.pdf');
    }

    private function buildReportData(Request $request): array
    {
        $restaurant = Auth::user()->restaurant;

        $startDate = $request->get('start_date', Carbon::now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));
        $paymentMethodFilter = $this->normalizePaymentMethodFilter($request->get('payment_method'));
        $cashierFilter = $this->normalizeCashierFilter($request->get('cashier'));
        $start = Carbon::parse($startDate, config('app.timezone'))->startOfDay();
        $end = Carbon::parse($endDate, config('app.timezone'))->endOfDay();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            [$startDate, $endDate] = [$start->format('Y-m-d'), $end->format('Y-m-d')];
        }

        $startUtc = $start->copy()->utc();
        $endUtc = $end->copy()->utc();

        $totalRevenue = $this->basePaidOrdersQuery($restaurant->id, $startUtc, $endUtc, $paymentMethodFilter, $cashierFilter)->sum('total');
        $totalOrders = $this->basePaidOrdersQuery($restaurant->id, $startUtc, $endUtc, $paymentMethodFilter, $cashierFilter)->count();

        $paidOrders = $this->basePaidOrdersQuery($restaurant->id, $startUtc, $endUtc, $paymentMethodFilter, $cashierFilter)
            ->select(['id', 'order_number', 'table_id', 'created_at', 'paid_at', 'total', 'payment_method', 'collected_by_user_id'])
            ->with(['collectedBy:id,name', 'table:id,number'])
            ->orderByDesc('paid_at')
            ->get();

        $avgTicket = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $pendingOrders = $restaurant->orders()
            ->where('status', 'pending')
            ->onLocalDay()
            ->count();

        $currentRangeDays = $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($currentRangeDays - 1)->startOfDay();

        $previousRevenue = $this->basePaidOrdersQuery($restaurant->id, $previousStart->copy()->utc(), $previousEnd->copy()->utc(), $paymentMethodFilter, $cashierFilter)->sum('total');
        $previousTotalOrders = $this->basePaidOrdersQuery($restaurant->id, $previousStart->copy()->utc(), $previousEnd->copy()->utc(), $paymentMethodFilter, $cashierFilter)->count();
        $previousPaidOrders = $this->basePaidOrdersQuery($restaurant->id, $previousStart->copy()->utc(), $previousEnd->copy()->utc(), $paymentMethodFilter, $cashierFilter)
            ->select(['created_at', 'paid_at', 'total'])
            ->get();
        $previousAvgTicket = $previousTotalOrders > 0 ? $previousRevenue / $previousTotalOrders : 0;
        $previousAvgCollectionMinutes = $previousPaidOrders
            ->filter(fn ($order) => $order->paid_at && $order->created_at)
            ->avg(fn ($order) => $order->created_at->diffInMinutes($order->paid_at)) ?? 0;

        $revenueChange = $previousRevenue > 0
            ? (($totalRevenue - $previousRevenue) / $previousRevenue) * 100
            : 0;
        $ordersChange = $previousTotalOrders > 0
            ? (($totalOrders - $previousTotalOrders) / $previousTotalOrders) * 100
            : 0;
        $avgTicketChange = $previousAvgTicket > 0
            ? (($avgTicket - $previousAvgTicket) / $previousAvgTicket) * 100
            : 0;

        $salesByDay = $paidOrders
            ->groupBy(fn ($order) => $order->paid_at?->timezone(config('app.timezone'))->format('Y-m-d'))
            ->map(fn ($orders, $date) => (object) [
                'date' => $date,
                'total' => $orders->sum('total'),
                'orders' => $orders->count(),
            ])
            ->sortBy('date')
            ->values();

        $topProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
            ->where('orders.restaurant_id', $restaurant->id)
            ->where('orders.status', 'paid')
            ->where('order_items.item_type', OrderItem::TYPE_PRODUCT)
            ->whereBetween('orders.paid_at', [$startUtc, $endUtc])
            ->when($paymentMethodFilter, function ($query) use ($paymentMethodFilter) {
                if ($paymentMethodFilter === self::PAYMENT_METHOD_UNREGISTERED) {
                    $query->whereNull('orders.payment_method');
                    return;
                }

                $query->where('orders.payment_method', $paymentMethodFilter);
            })
            ->when($cashierFilter, fn ($query) => $query->where('orders.collected_by_user_id', $cashierFilter))
            ->selectRaw($this->orderItemNameSelect('products').', SUM(order_items.quantity) as total_quantity, SUM(order_items.subtotal) as total_revenue')
            ->groupBy(...$this->orderItemNameGroupBy('order_items.product_id', 'products.name'))
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        $topCombos = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('combos', 'order_items.combo_id', '=', 'combos.id')
            ->where('orders.restaurant_id', $restaurant->id)
            ->where('orders.status', 'paid')
            ->where('order_items.item_type', OrderItem::TYPE_COMBO)
            ->whereBetween('orders.paid_at', [$startUtc, $endUtc])
            ->when($paymentMethodFilter, function ($query) use ($paymentMethodFilter) {
                if ($paymentMethodFilter === self::PAYMENT_METHOD_UNREGISTERED) {
                    $query->whereNull('orders.payment_method');
                    return;
                }

                $query->where('orders.payment_method', $paymentMethodFilter);
            })
            ->when($cashierFilter, fn ($query) => $query->where('orders.collected_by_user_id', $cashierFilter))
            ->selectRaw($this->orderItemNameSelect('combos').', SUM(order_items.quantity) as total_quantity, SUM(order_items.subtotal) as total_revenue')
            ->groupBy(...$this->orderItemNameGroupBy('order_items.combo_id', 'combos.name'))
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();

        $salesByHour = $paidOrders
            ->groupBy(fn ($order) => (int) $order->paid_at?->timezone(config('app.timezone'))->format('H'))
            ->map(fn ($orders, $hour) => (object) [
                'hour' => (int) $hour,
                'orders' => $orders->count(),
                'revenue' => $orders->sum('total'),
            ])
            ->sortBy('hour')
            ->values();

        $topTables = DB::table('orders')
            ->join('tables', 'orders.table_id', '=', 'tables.id')
            ->where('orders.restaurant_id', $restaurant->id)
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$startUtc, $endUtc])
            ->when($paymentMethodFilter, function ($query) use ($paymentMethodFilter) {
                if ($paymentMethodFilter === self::PAYMENT_METHOD_UNREGISTERED) {
                    $query->whereNull('orders.payment_method');
                    return;
                }

                $query->where('orders.payment_method', $paymentMethodFilter);
            })
            ->when($cashierFilter, fn ($query) => $query->where('orders.collected_by_user_id', $cashierFilter))
            ->select(
                'tables.number',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('SUM(orders.total) as total_revenue')
            )
            ->groupBy('tables.id', 'tables.number')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        $paymentMethods = $this->basePaidOrdersQuery($restaurant->id, $startUtc, $endUtc, $paymentMethodFilter, $cashierFilter)
            ->selectRaw('COALESCE(orders.payment_method, ?) as payment_method, COUNT(orders.id) as total_orders, SUM(orders.total) as total_revenue', [self::PAYMENT_METHOD_UNREGISTERED])
            ->groupBy('orders.payment_method')
            ->orderByDesc('total_revenue')
            ->get()
            ->map(function ($row) {
                $row->label = Order::PAYMENT_METHODS[$row->payment_method] ?? 'No registrado';
                return $row;
            });

        $cashierPerformance = $this->basePaidOrdersQuery($restaurant->id, $startUtc, $endUtc, $paymentMethodFilter, $cashierFilter)
            ->join('users', 'orders.collected_by_user_id', '=', 'users.id')
            ->selectRaw('users.id as id, users.name as name, COUNT(orders.id) as total_orders, SUM(orders.total) as total_revenue')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total_revenue')
            ->limit(8)
            ->get();

        $avgCollectionMinutes = $paidOrders
            ->filter(fn ($order) => $order->paid_at && $order->created_at)
            ->avg(fn ($order) => $order->created_at->diffInMinutes($order->paid_at));
        $avgCollectionChange = $previousAvgCollectionMinutes > 0
            ? (($avgCollectionMinutes - $previousAvgCollectionMinutes) / $previousAvgCollectionMinutes) * 100
            : 0;

        $todayStartUtc = Carbon::today(config('app.timezone'))->startOfDay()->utc();
        $todayEndUtc = Carbon::today(config('app.timezone'))->endOfDay()->utc();

        $todayRevenue = $restaurant->orders()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$todayStartUtc, $todayEndUtc])
            ->sum('total');

        $todayOrders = $restaurant->orders()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$todayStartUtc, $todayEndUtc])
            ->count();

        $availableCashiers = $this->basePaidOrdersQuery($restaurant->id, $startUtc, $endUtc, $paymentMethodFilter, null)
            ->join('users', 'orders.collected_by_user_id', '=', 'users.id')
            ->select('users.id', 'users.name')
            ->distinct()
            ->orderBy('users.name')
            ->get();

        $selectedPaymentLabel = $paymentMethodFilter
            ? (Order::PAYMENT_METHODS[$paymentMethodFilter] ?? 'No registrado')
            : 'Todos';

        $selectedCashier = $cashierFilter !== null && $availableCashiers->contains('id', $cashierFilter)
            ? $cashierFilter
            : null;

        $selectedCashierLabel = $selectedCashier !== null
            ? ($availableCashiers->firstWhere('id', $selectedCashier)?->name ?? 'Todos')
            : 'Todos';

        $bestMethod = $paymentMethods->first();
        $bestCashier = $cashierPerformance->first();
        $bestProduct = $topProducts->first();
        $bestCombo = $topCombos->first();
        $bestTable = $topTables->first();
        $peakHour = $salesByHour->sortByDesc('orders')->first();
        $bestDay = $salesByDay->sortByDesc('total')->first();
        $strongestDays = $salesByDay->sortByDesc('total')->take(3)->values();
        $weakestDays = $salesByDay->sortBy('total')->take(3)->values();

        $dailyRevenueChart = $this->buildChartRows(
            $salesByDay->sortByDesc('total')->take(7)->sortBy('date')->values(),
            fn ($day) => (float) $day->total,
            fn ($day) => Carbon::parse($day->date)->format('d/m')
        );

        $hourlyOrdersChart = $this->buildChartRows(
            $salesByHour->sortByDesc('orders')->take(6)->sortBy('hour')->values(),
            fn ($hour) => (float) $hour->orders,
            fn ($hour) => str_pad((string) $hour->hour, 2, '0', STR_PAD_LEFT).':00'
        );

        $paymentMethodChart = $this->buildChartRows(
            $paymentMethods->take(5)->values(),
            fn ($method) => (float) $method->total_revenue,
            fn ($method) => $method->label
        );

        $cashierChart = $this->buildChartRows(
            $cashierPerformance->take(5)->values(),
            fn ($cashier) => (float) $cashier->total_revenue,
            fn ($cashier) => $cashier->name
        );

        $autoInsights = $this->buildAutoInsights([
            'totalRevenue' => (float) $totalRevenue,
            'totalOrders' => (int) $totalOrders,
            'avgTicket' => (float) $avgTicket,
            'avgCollectionMinutes' => (float) ($avgCollectionMinutes ?? 0),
            'pendingOrders' => (int) $pendingOrders,
            'bestMethod' => $bestMethod,
            'bestCashier' => $bestCashier,
            'bestProduct' => $bestProduct,
            'bestCombo' => $bestCombo,
            'bestTable' => $bestTable,
            'peakHour' => $peakHour,
            'bestDay' => $bestDay,
            'revenueChange' => (float) $revenueChange,
        ]);

        $operationalAlerts = $this->buildOperationalAlerts([
            'avgCollectionMinutes' => (float) ($avgCollectionMinutes ?? 0),
            'pendingOrders' => (int) $pendingOrders,
            'revenueChange' => (float) $revenueChange,
            'bestMethod' => $bestMethod,
            'totalRevenue' => (float) $totalRevenue,
            'totalOrders' => (int) $totalOrders,
        ]);

        $reportGeneratedAt = now()->timezone(config('app.timezone'));
        $comparisonSummary = [
            [
                'label' => 'Ventas totales',
                'current' => 'S/ '.number_format($totalRevenue, 2),
                'previous' => 'S/ '.number_format($previousRevenue, 2),
                'change' => $revenueChange,
                'trend' => $this->resolveTrend($revenueChange),
            ],
            [
                'label' => 'Cobros cerrados',
                'current' => number_format($totalOrders, 0),
                'previous' => number_format($previousTotalOrders, 0),
                'change' => $ordersChange,
                'trend' => $this->resolveTrend($ordersChange),
            ],
            [
                'label' => 'Ticket promedio',
                'current' => 'S/ '.number_format($avgTicket, 2),
                'previous' => 'S/ '.number_format($previousAvgTicket, 2),
                'change' => $avgTicketChange,
                'trend' => $this->resolveTrend($avgTicketChange),
            ],
            [
                'label' => 'Tiempo promedio de cobro',
                'current' => number_format($avgCollectionMinutes, 0).' min',
                'previous' => number_format($previousAvgCollectionMinutes, 0).' min',
                'change' => $avgCollectionChange,
                'trend' => $this->resolveTrend($avgCollectionChange, true),
            ],
        ];

        return [
            'totalRevenue' => $totalRevenue,
            'totalOrders' => $totalOrders,
            'avgTicket' => $avgTicket,
            'pendingOrders' => $pendingOrders,
            'revenueChange' => $revenueChange,
            'salesByDay' => $salesByDay,
            'topProducts' => $topProducts,
            'topCombos' => $topCombos,
            'salesByHour' => $salesByHour,
            'topTables' => $topTables,
            'paymentMethods' => $paymentMethods,
            'cashierPerformance' => $cashierPerformance,
            'avgCollectionMinutes' => (float) ($avgCollectionMinutes ?? 0),
            'paymentMethodLabels' => Order::PAYMENT_METHODS,
            'todayRevenue' => $todayRevenue,
            'todayOrders' => $todayOrders,
            'previousRevenue' => $previousRevenue,
            'previousTotalOrders' => $previousTotalOrders,
            'previousAvgTicket' => $previousAvgTicket,
            'previousAvgCollectionMinutes' => (float) $previousAvgCollectionMinutes,
            'ordersChange' => $ordersChange,
            'avgTicketChange' => $avgTicketChange,
            'avgCollectionChange' => $avgCollectionChange,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'previousStartDate' => $previousStart->format('Y-m-d'),
            'previousEndDate' => $previousEnd->format('Y-m-d'),
            'selectedPaymentMethod' => $paymentMethodFilter,
            'selectedCashier' => $selectedCashier,
            'selectedPaymentLabel' => $selectedPaymentLabel,
            'selectedCashierLabel' => $selectedCashierLabel,
            'availableCashiers' => $availableCashiers,
            'paidOrders' => $paidOrders,
            'restaurant' => $restaurant,
            'bestMethod' => $bestMethod,
            'bestCashier' => $bestCashier,
            'bestProduct' => $bestProduct,
            'bestCombo' => $bestCombo,
            'bestTable' => $bestTable,
            'peakHour' => $peakHour,
            'bestDay' => $bestDay,
            'strongestDays' => $strongestDays,
            'weakestDays' => $weakestDays,
            'dailyRevenueChart' => $dailyRevenueChart,
            'hourlyOrdersChart' => $hourlyOrdersChart,
            'paymentMethodChart' => $paymentMethodChart,
            'cashierChart' => $cashierChart,
            'comparisonSummary' => $comparisonSummary,
            'autoInsights' => $autoInsights,
            'operationalAlerts' => $operationalAlerts,
            'reportGeneratedAt' => $reportGeneratedAt,
        ];
    }

    private function buildChartRows(Collection $rows, callable $valueResolver, callable $labelResolver): array
    {
        $maxValue = (float) $rows->map($valueResolver)->max();

        return $rows
            ->map(function ($row) use ($valueResolver, $labelResolver, $maxValue) {
                $value = (float) $valueResolver($row);
                $width = $maxValue > 0 ? max(($value / $maxValue) * 100, 8) : 0;

                return [
                    'label' => $labelResolver($row),
                    'value' => $value,
                    'formatted_value' => number_format($value, $value === floor($value) ? 0 : 2),
                    'width' => $width,
                    'relative_percentage' => number_format($width, 0).'%',
                    'bar' => $value > 0 ? str_repeat('#', max((int) round($width / 8), 1)) : '',
                ];
            })
            ->values()
            ->all();
    }

    private function buildAutoInsights(array $context): array
    {
        $insights = [];

        if ($context['bestMethod'] && $context['totalRevenue'] > 0) {
            $share = ($context['bestMethod']->total_revenue / $context['totalRevenue']) * 100;
            $insights[] = 'El metodo '.$context['bestMethod']->label.' concentra '.number_format($share, 1).'% de la facturacion del periodo y mueve S/ '.number_format($context['bestMethod']->total_revenue, 2).'.';
        }

        if ($context['bestCashier']) {
            $avgPerCashier = $context['bestCashier']->total_orders > 0
                ? $context['bestCashier']->total_revenue / $context['bestCashier']->total_orders
                : 0;

            $insights[] = $context['bestCashier']->name.' lidera caja con '.$context['bestCashier']->total_orders.' cobros y un ticket promedio de S/ '.number_format($avgPerCashier, 2).'.';
        }

        if ($context['bestProduct']) {
            $insights[] = 'El producto '.$context['bestProduct']->name.' es el principal impulsor del periodo con '.$context['bestProduct']->total_quantity.' unidades y S/ '.number_format($context['bestProduct']->total_revenue, 2).' facturados.';
        }

        if ($context['peakHour']) {
            $insights[] = 'La hora pico de cobro ocurre a las '.str_pad((string) $context['peakHour']->hour, 2, '0', STR_PAD_LEFT).':00 con '.$context['peakHour']->orders.' cobros registrados.';
        }

        if ($context['bestDay']) {
            $insights[] = 'El mejor dia del rango fue el '.Carbon::parse($context['bestDay']->date)->format('d/m/Y').' con S/ '.number_format($context['bestDay']->total, 2).' y '.$context['bestDay']->orders.' ordenes pagadas.';
        }

        if ($context['totalOrders'] > 0) {
            $insights[] = 'El negocio cerro '.$context['totalOrders'].' cobros en el periodo con ticket promedio de S/ '.number_format($context['avgTicket'], 2).'.';
        }

        return array_slice($insights, 0, 6);
    }

    private function buildOperationalAlerts(array $context): array
    {
        $alerts = [];

        if ($context['avgCollectionMinutes'] >= 45) {
            $alerts[] = 'Alerta: el tiempo promedio de cobro supera los 45 minutos. Conviene revisar tiempos de entrega y cierre en caja.';
        } elseif ($context['avgCollectionMinutes'] > 0) {
            $alerts[] = 'Control: el tiempo promedio de cobro se mantiene en '.number_format($context['avgCollectionMinutes'], 0).' minutos.';
        }

        if ($context['pendingOrders'] > 0) {
            $alerts[] = 'Atencion: hay '.$context['pendingOrders'].' pedidos pendientes hoy que aun no llegan a cobro.';
        }

        if ($context['revenueChange'] <= -10) {
            $alerts[] = 'Alerta: la facturacion cayo '.number_format(abs($context['revenueChange']), 1).'% frente al periodo anterior comparable.';
        } elseif ($context['revenueChange'] >= 10) {
            $alerts[] = 'Impulso: la facturacion crecio '.number_format($context['revenueChange'], 1).'% frente al periodo anterior comparable.';
        }

        if ($context['bestMethod'] && $context['totalRevenue'] > 0) {
            $methodShare = ($context['bestMethod']->total_revenue / $context['totalRevenue']) * 100;
            if ($methodShare >= 55) {
                $alerts[] = 'Dependencia: '.$context['bestMethod']->label.' concentra '.number_format($methodShare, 1).'% de ingresos. Vale diversificar o asegurar ese flujo.';
            }
        }

        if ($context['totalOrders'] === 0) {
            $alerts[] = 'Sin actividad: no existen cobros en el rango filtrado.';
        }

        return array_slice($alerts, 0, 5);
    }

    private function resolveTrend(float $change, bool $improvesWhenLower = false): array
    {
        if (abs($change) < 3) {
            return [
                'label' => 'Estable',
                'tone' => 'neutral',
            ];
        }

        $isUp = $change > 0;

        if ($improvesWhenLower) {
            return [
                'label' => $isUp ? 'Sube' : 'Baja',
                'tone' => $isUp ? 'negative' : 'positive',
            ];
        }

        return [
            'label' => $isUp ? 'Sube' : 'Baja',
            'tone' => $isUp ? 'positive' : 'negative',
        ];
    }

    private function basePaidOrdersQuery(int $restaurantId, Carbon $startUtc, Carbon $endUtc, ?string $paymentMethodFilter, ?int $cashierFilter): Builder
    {
        return Order::query()
            ->where('orders.restaurant_id', $restaurantId)
            ->where('orders.status', 'paid')
            ->whereBetween('orders.paid_at', [$startUtc, $endUtc])
            ->when($paymentMethodFilter, function ($query) use ($paymentMethodFilter) {
                if ($paymentMethodFilter === self::PAYMENT_METHOD_UNREGISTERED) {
                    $query->whereNull('orders.payment_method');
                    return;
                }

                $query->where('orders.payment_method', $paymentMethodFilter);
            })
            ->when($cashierFilter, fn ($query) => $query->where('orders.collected_by_user_id', $cashierFilter));
    }

    private function normalizePaymentMethodFilter(mixed $paymentMethodFilter): ?string
    {
        if (! is_string($paymentMethodFilter) || $paymentMethodFilter === '') {
            return null;
        }

        if ($paymentMethodFilter === self::PAYMENT_METHOD_UNREGISTERED) {
            return $paymentMethodFilter;
        }

        return array_key_exists($paymentMethodFilter, Order::PAYMENT_METHODS)
            ? $paymentMethodFilter
            : null;
    }

    private function normalizeCashierFilter(mixed $cashierFilter): ?int
    {
        if ($cashierFilter === null || $cashierFilter === '') {
            return null;
        }

        if (filter_var($cashierFilter, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        $cashierId = (int) $cashierFilter;

        return $cashierId > 0 ? $cashierId : null;
    }

    private function orderItemNameSelect(string $fallbackTable): string
    {
        if ($this->hasOrderItemNameColumn()) {
            return 'COALESCE(order_items.item_name, '.$fallbackTable.'.name) as name';
        }

        return $fallbackTable.'.name as name';
    }

    /**
     * @return array<int, string>
     */
    private function orderItemNameGroupBy(string $baseIdColumn, string $fallbackNameColumn): array
    {
        $columns = [$baseIdColumn, $fallbackNameColumn];

        if ($this->hasOrderItemNameColumn()) {
            $columns[] = 'order_items.item_name';
        }

        return $columns;
    }

    private function hasOrderItemNameColumn(): bool
    {
        if ($this->hasOrderItemNameColumn === null) {
            $this->hasOrderItemNameColumn = Schema::hasColumn('order_items', 'item_name');
        }

        return $this->hasOrderItemNameColumn;
    }
}