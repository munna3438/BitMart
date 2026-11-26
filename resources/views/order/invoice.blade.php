<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $order['number'] }} — BitMart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                padding: 0 !important;
            }
            .invoice-card {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
            @page {
                margin: 12mm;
                size: A4 portrait;
            }
        }
    </style>
</head>
<body class="bg-neutral-100 font-sans text-neutral-800 antialiased min-h-screen py-6 sm:py-10">

    {{-- Top Action Toolbar (Hidden during Print) --}}
    <div class="no-print mx-auto mb-6 max-w-4xl px-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('order.success', $order['number']) }}" class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 shadow-2xs transition hover:bg-neutral-50">
            <x-icon name="arrow-right" class="size-4 rotate-180" />
            Back to Order
        </a>

        <div class="flex items-center gap-2.5">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg bg-primary-700 px-5 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]">
                <x-icon name="printer" class="size-4" />
                Print / Download PDF
            </button>
        </div>
    </div>

    {{-- Printable Invoice Document Container --}}
    <main class="invoice-card mx-auto max-w-4xl rounded-2xl border border-neutral-200 bg-white p-6 sm:p-10 shadow-xs">

        {{-- Invoice Header --}}
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-6 border-b border-neutral-200 pb-8">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex size-9 items-center justify-center rounded-xl bg-primary-700 text-white font-extrabold text-lg">B</span>
                    <span class="text-2xl font-extrabold tracking-tight text-neutral-900">BitMart</span>
                </div>
                <p class="mt-2 text-xs text-neutral-500 leading-relaxed">
                    BitMart Online Retail Ltd.<br>
                    Dhaka, Bangladesh<br>
                    Helpline: 09612-000-000 · support@bitmart.com<br>
                    www.bitmart.test
                </p>
            </div>

            <div class="sm:text-right">
                <span class="inline-block rounded-md bg-neutral-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-neutral-700">Tax Invoice</span>
                <h1 class="mt-2 text-xl font-extrabold text-neutral-900 font-mono">{{ $order['number'] }}</h1>
                <p class="mt-1 text-xs text-neutral-500">Date: <span class="font-medium text-neutral-800">{{ $order['placedAt'] }}</span></p>
                <div class="mt-2 flex sm:justify-end gap-2">
                    <span @class([
                        'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider',
                        'bg-success-50 text-success-700 border border-success-200' => $order['paymentStatusValue'] === 'paid',
                        'bg-amber-50 text-amber-800 border border-amber-200' => $order['paymentStatusValue'] !== 'paid',
                    ])>
                        <x-icon :name="$order['paymentStatusValue'] === 'paid' ? 'check' : 'clock'" class="size-3" />
                        {{ $order['paymentStatus'] }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Customer & Order Meta Information --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 py-6 border-b border-neutral-200 text-xs sm:text-sm">
            <div>
                <p class="font-bold uppercase tracking-wider text-neutral-400 text-[11px]">Billed & Shipped To</p>
                <p class="mt-2 font-bold text-neutral-900 text-base">{{ $order['address']['name'] }}</p>
                <p class="mt-1 text-neutral-600 leading-relaxed">
                    {{ $order['address']['line'] }}<br>
                    {{ $order['address']['area'] }}<br>
                    Phone: <span class="font-medium text-neutral-800">{{ $order['address']['phone'] }}</span>
                </p>
            </div>

            <div class="sm:text-right space-y-2">
                <p class="font-bold uppercase tracking-wider text-neutral-400 text-[11px]">Order Details</p>
                <div class="flex sm:justify-end gap-2 text-xs">
                    <span class="text-neutral-500">Payment Method:</span>
                    <strong class="text-neutral-900">{{ $order['paymentMethod'] }}</strong>
                </div>
                <div class="flex sm:justify-end gap-2 text-xs">
                    <span class="text-neutral-500">Order Status:</span>
                    <strong class="text-neutral-900">{{ $order['status'] }}</strong>
                </div>
                @if (! empty($order['paidPayment']['gatewayTransactionId']))
                    <div class="flex sm:justify-end gap-2 text-xs">
                        <span class="text-neutral-500">Transaction ID:</span>
                        <strong class="font-mono text-neutral-900">{{ $order['paidPayment']['gatewayTransactionId'] }}</strong>
                    </div>
                @endif
                @if ($order['trackingNumber'])
                    <div class="flex sm:justify-end gap-2 text-xs">
                        <span class="text-neutral-500">Tracking Number:</span>
                        <strong class="font-mono text-neutral-900">{{ $order['trackingNumber'] }}</strong>
                    </div>
                @endif
            </div>
        </div>

        {{-- Ordered Items Table --}}
        <div class="py-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-400 mb-4">Purchased Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-neutral-300 text-neutral-500 text-[11px] font-bold uppercase tracking-wider">
                            <th class="py-3 pr-4 font-semibold">Item Details</th>
                            <th class="py-3 px-4 text-center font-semibold">Qty</th>
                            <th class="py-3 px-4 text-right font-semibold">Unit Price</th>
                            <th class="py-3 pl-4 text-right font-semibold">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @foreach ($order['lines'] as $line)
                            <tr>
                                <td class="py-3.5 pr-4">
                                    <div class="font-semibold text-neutral-900">{{ $line['name'] }}</div>
                                    <div class="text-[11px] text-neutral-500">
                                        Size: {{ $line['size'] }} · Color: {{ $line['color'] }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-center tabular-nums text-neutral-700">{{ $line['quantity'] }}</td>
                                <td class="py-3.5 px-4 text-right tabular-nums text-neutral-700">৳{{ number_format($line['price']) }}</td>
                                <td class="py-3.5 pl-4 text-right font-semibold tabular-nums text-neutral-900">৳{{ number_format($line['lineTotal']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Totals Summary Section --}}
        <div class="border-t border-neutral-200 pt-6 flex flex-col sm:flex-row justify-between gap-6">
            <div class="max-w-xs text-xs text-neutral-500">
                <p class="font-bold uppercase tracking-wider text-neutral-400 text-[11px]">Notice</p>
                <p class="mt-1 leading-relaxed">
                    Thank you for shopping at BitMart. Please keep this invoice for warranty and return claims within 7 days of delivery.
                </p>
            </div>

            <div class="w-full sm:max-w-xs space-y-2 text-xs sm:text-sm">
                <div class="flex justify-between py-1 text-neutral-600">
                    <span>Subtotal</span>
                    <span class="font-medium tabular-nums text-neutral-900">৳{{ number_format($order['summary']['subtotal']) }}</span>
                </div>
                <div class="flex justify-between py-1 text-neutral-600">
                    <span>Delivery Charge</span>
                    <span class="font-medium tabular-nums text-neutral-900">
                        {{ $order['summary']['delivery'] === 0 ? 'Free' : '৳'.number_format($order['summary']['delivery']) }}
                    </span>
                </div>
                @if ($order['summary']['discount'] > 0)
                    <div class="flex justify-between py-1 text-success-700 font-semibold">
                        <span>Discount</span>
                        <span class="tabular-nums">-৳{{ number_format($order['summary']['discount']) }}</span>
                    </div>
                @endif
                <div class="flex justify-between border-t border-neutral-300 pt-2.5 text-base font-extrabold text-neutral-900">
                    <span>Total Amount</span>
                    <span class="tabular-nums">৳{{ number_format($order['summary']['total']) }}</span>
                </div>
            </div>
        </div>

        {{-- Footer signature & stamp placeholder --}}
        <div class="mt-12 pt-6 border-t border-neutral-100 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-neutral-400">
            <p>BitMart — Computer Generated Invoice, no signature required.</p>
            <p>Support: 09612-000-000 · support@bitmart.com</p>
        </div>

    </main>

</body>
</html>
