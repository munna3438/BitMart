<x-layouts.admin heading="Sales & Revenue Report" description="Comprehensive breakdown of store sales, order volume, and average order value.">

    @include('admin.reports.partials.nav', ['active' => 'sales'])

    @include('admin.reports.partials.filters', [
        'action' => route('admin.reports.index'),
        'filters' => $filters,
        'branches' => $branches,
        'categories' => $categories,
        'showCategory' => true,
        'showBranch' => true,
        'showDates' => true,
    ])

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Total Sales</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ \App\Support\Money::format($summary['total_sales']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Net revenue across filtered period</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Orders Count</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ number_format($summary['total_orders']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Non-cancelled orders</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Average Order Value (AOV)</p>
            <p class="mt-2 text-2xl font-extrabold text-primary-700">{{ \App\Support\Money::format($summary['average_order_value']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Revenue per order</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Total Discounts</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ \App\Support\Money::format($summary['total_discount']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Promotions & coupons deducted</p>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        @if ($orders->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">No orders match these criteria.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Order</th>
                            <th class="px-4 py-3 font-semibold">Customer</th>
                            <th class="px-4 py-3 font-semibold">Branch</th>
                            <th class="px-4 py-3 font-semibold">Items</th>
                            <th class="px-4 py-3 font-semibold text-right">Subtotal</th>
                            <th class="px-4 py-3 font-semibold text-right">Discount</th>
                            <th class="px-4 py-3 font-semibold text-right">Total</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($orders as $order)
                            <tr class="transition hover:bg-neutral-50/80">
                                <td class="px-4 py-3 font-semibold text-primary-700">
                                    <a href="{{ route('admin.orders.show', $order->number) }}" class="hover:underline">{{ $order->number }}</a>
                                </td>
                                <td class="px-4 py-3 text-neutral-800">
                                    <p class="font-medium">{{ $order->customer_name }}</p>
                                    <p class="text-xs text-neutral-400">{{ $order->customer_phone }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-600">
                                    {{ $order->branch?->name ?? 'Online Store' }}
                                </td>
                                <td class="px-4 py-3 text-neutral-600">
                                    {{ $order->items_count }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-700">
                                    {{ \App\Support\Money::format($order->subtotal) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-error-700">
                                    {{ $order->discount_amount ? '-'.\App\Support\Money::format($order->discount_amount) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold tabular-nums text-neutral-900">
                                    {{ \App\Support\Money::format($order->total) }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-700">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-500">
                                    {{ ($order->placed_at ?? $order->created_at)?->format('j M Y, g:i A') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="border-t border-neutral-200 px-4 py-3">
                    {{ $orders->links() }}
                </div>
            @endif
        @endif
    </section>

</x-layouts.admin>
