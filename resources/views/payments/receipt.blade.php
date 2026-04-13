<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order->restaurant->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: 80mm auto;
            margin: 4mm;
        }

        .receipt-ticket {
            font-family: "Courier New", Courier, monospace;
            letter-spacing: 0.01em;
            color: #111827;
        }

        .receipt-block p {
            margin: 0;
        }

        .receipt-table {
            border-collapse: collapse;
            width: 100%;
            table-layout: fixed;
        }

        .receipt-table td {
            vertical-align: top;
        }

        .receipt-rule {
            border-top: 1px dashed rgba(17, 24, 39, 0.62);
        }

        .receipt-rule-strong {
            border-top: 1px solid rgba(17, 24, 39, 0.92);
        }

        .receipt-kicker {
            font-size: 10px;
            letter-spacing: 0.28em;
        }

        .receipt-micro {
            font-size: 11px;
            line-height: 1.45;
        }

        .receipt-amount {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum" 1;
        }

        .receipt-title {
            font-size: 16px;
            letter-spacing: 0.08em;
        }

        .receipt-col-qty {
            width: 14%;
        }

        .receipt-col-description {
            width: 42%;
        }

        .receipt-col-unit,
        .receipt-col-total {
            width: 22%;
        }

        .receipt-description-name {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .receipt-description-note {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            overflow: hidden;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        @media print {
            .receipt-toolbar {
                display: none !important;
            }

            html,
            body {
                background: white !important;
                color: #000 !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .receipt-shell {
                box-shadow: none !important;
                border: 0 !important;
                margin: 0 !important;
                max-width: none !important;
                border-radius: 0 !important;
                width: 100% !important;
            }

            .receipt-print-card,
            .receipt-meta-card,
            .receipt-note-card,
            .receipt-summary-card {
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            .receipt-ticket img {
                max-height: 56px !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-[linear-gradient(180deg,#eef5ff,#f8fbff)] px-4 py-6 text-[color:var(--app-ink)] sm:px-6">
    <div class="receipt-toolbar mx-auto mb-4 flex max-w-md flex-wrap items-center justify-between gap-3">
        <a href="{{ route('payments.index') }}" class="app-muted-btn gap-2 text-sm">
            <iconify-icon icon="mdi:arrow-left" class="text-lg"></iconify-icon>
            Volver a cobros
        </a>
        <button type="button" onclick="printReceipt()" class="app-primary-btn gap-2 text-sm">
            <iconify-icon icon="mdi:printer-outline" class="text-lg"></iconify-icon>
            Imprimir boleta
        </button>
    </div>

    <main class="receipt-shell receipt-ticket mx-auto max-w-[320px] border border-[rgba(17,24,39,0.2)] bg-white shadow-[0_18px_40px_rgba(15,50,104,0.12)]">
        <section class="receipt-print-card px-4 py-4 text-[13px] leading-[1.35]">
            <header class="text-center">
                @if($order->restaurant->logo)
                    <div class="mb-2.5 flex justify-center">
                        <div class="flex h-14 w-14 items-center justify-center overflow-hidden border border-[rgba(17,24,39,0.16)] bg-white p-2">
                            <img src="{{ asset('storage/'.$order->restaurant->logo) }}" alt="Logo de {{ $order->restaurant->name }}" class="max-h-full max-w-full object-contain">
                        </div>
                    </div>
                @endif

                <h1 class="receipt-title font-bold uppercase text-[#111827]">{{ $order->restaurant->name }}</h1>
                <p class="receipt-kicker mt-1 uppercase text-[#6b7280]">Comprobante interno</p>
                <div class="receipt-micro mt-2.5 space-y-0.5 text-[#4b5563]">
                    <p>{{ $order->restaurant->whatsapp_number ?: 'Contacto no registrado' }}</p>
                    <p>PEDIDO {{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                    <p>PAGO {{ optional($order->paid_at)?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                </div>
            </header>

            <div class="receipt-rule mt-3"></div>

            <section class="receipt-block receipt-meta-card receipt-micro mt-3 space-y-0.5 text-[#111827]">
                <p class="font-semibold uppercase text-[#6b7280]">Detalle de operacion</p>
                <p>COMPROBANTE : {{ ltrim($order->order_number, '#') }}</p>
                <p>FECHA PEDIDO : {{ $order->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                <p>FECHA PAGO   : {{ optional($order->paid_at)?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
                <p>SALON / MESA : {{ $order->table?->number ?? 'SIN MESA' }}</p>
                <p>PAGO         : {{ strtoupper($order->payment_method_label ?? 'NO REGISTRADO') }}</p>
                <p>CAJERO       : {{ strtoupper($order->collectedBy?->name ?? 'NO REGISTRADO') }}</p>
                <p>ESTADO       : PAGADA</p>
                <p>TOTAL ITEMS  : {{ $order->items->sum('quantity') }}</p>
            </section>

            <section class="mt-3">
                <table class="receipt-table receipt-micro">
                    <colgroup>
                        <col class="receipt-col-qty">
                        <col class="receipt-col-description">
                        <col class="receipt-col-unit">
                        <col class="receipt-col-total">
                    </colgroup>
                    <thead>
                        <tr class="text-[#6b7280]">
                            <th class="pb-1.5 pr-2 text-left font-semibold uppercase">Cant</th>
                            <th class="pb-1.5 pr-2 text-left font-semibold uppercase">Descripcion</th>
                            <th class="pb-1.5 pr-1 text-right font-semibold uppercase">P.Unit</th>
                            <th class="pb-1.5 text-right font-semibold uppercase">Importe</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td class="py-1 pr-2 text-left text-[#111827]">{{ number_format($item->quantity, 0) }}</td>
                                <td class="py-1 pr-2 text-[#111827]">
                                    <div class="receipt-description-name font-semibold uppercase leading-[1.2]">{{ $item->display_name }}</div>
                                    @if($item->combo_id)
                                        <div class="receipt-description-note mt-0.5 text-[10px] leading-[1.2] text-[#6b7280]">COMBO</div>
                                    @endif
                                    @if($item->notes)
                                        <div class="receipt-description-note mt-0.5 text-[10px] leading-[1.2] text-[#6b7280]">{{ $item->notes }}</div>
                                    @endif
                                </td>
                                <td class="receipt-amount py-1 pr-1 text-right text-[#111827]">{{ number_format($item->unit_price, 2) }}</td>
                                <td class="receipt-amount py-1 text-right text-[#111827]">{{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <div class="receipt-rule mt-3"></div>

            <section class="receipt-summary-card receipt-micro mt-3 ml-auto w-full max-w-[220px] text-[#111827]">
                <div class="flex items-center justify-between gap-3 py-0.5">
                    <span class="uppercase text-[#6b7280]">Subtotal</span>
                    <span class="receipt-amount">{{ number_format($order->subtotal_before_discounts ?: $order->items->sum('subtotal'), 2) }}</span>
                </div>
                @if($order->discount_total > 0)
                    <div class="flex items-center justify-between gap-3 py-0.5">
                        <span class="uppercase text-[#6b7280]">Descuento</span>
                        <span class="receipt-amount">-{{ number_format($order->discount_total, 2) }}</span>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-3 py-0.5">
                    <span class="uppercase text-[#6b7280]">Pagado</span>
                    <span class="receipt-amount">{{ number_format($order->total, 2) }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-0.5">
                    <span class="uppercase text-[#6b7280]">Vuelto</span>
                    <span class="receipt-amount">0.00</span>
                </div>
                <div class="receipt-rule-strong mt-1.5"></div>
                <div class="flex items-center justify-between gap-3 pt-1.5 text-[13px] font-bold uppercase tracking-[0.08em] text-[#111827]">
                    <span>Total venta</span>
                    <span class="receipt-amount">S/{{ number_format($order->total, 2) }}</span>
                </div>
            </section>

            @if($order->discounts->isNotEmpty())
                <div class="receipt-rule mt-3"></div>

                <section class="receipt-block receipt-micro mt-3 text-[#111827]">
                    <p class="font-semibold uppercase text-[#6b7280]">Descuentos aplicados</p>
                    <div class="mt-2 space-y-1.5">
                        @foreach($order->discounts as $discount)
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold uppercase">{{ $discount->name }}</p>
                                    @if($discount->reason)
                                        <p class="text-[#6b7280]">{{ $discount->reason }}</p>
                                    @endif
                                </div>
                                <span class="receipt-amount">-{{ number_format($discount->amount, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <div class="receipt-rule mt-3"></div>

            <footer class="receipt-micro pt-3 text-center text-[#111827]">
                <p class="font-semibold uppercase tracking-[0.12em]">Comprobante de pago interno</p>
                <p class="mt-1.5 text-[#6b7280]">No valido como comprobante tributario oficial.</p>
                <p class="mt-1.5 font-semibold uppercase tracking-[0.12em]">Gracias por su preferencia</p>
            </footer>
        </section>
    </main>

    <script>
        function printReceipt() {
            const originalTitle = document.title;
            document.title = '';
            window.print();
            window.setTimeout(() => {
                document.title = originalTitle;
            }, 300);
        }

        window.addEventListener('afterprint', () => {
            document.title = @js($order->restaurant->name);
        });
    </script>
</body>
</html>