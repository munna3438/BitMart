<x-layouts.admin heading="Profit & Loss Report" description="Gross profit, cost of goods sold (COGS), discounts, and product-level margin analysis.">

    @include('admin.reports.partials.nav', ['active' => 'profit_loss'])

    @include('admin.reports.partials.filters', [
        'action' => route('admin.reports.profit_loss'),
        'filters' => $filters,
        'branches' => $branches,
        'categories' => $categories,
        'showCategory' => true,
        'showBranch' => true,
        'showDates' => true,
    ])

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Total Selling Price</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ \App\Support\Money::format($summary['total_selling_price']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Gross item revenue</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Total Cost Price (COGS)</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ \App\Support\Money::format($summary['total_cost_price']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Base inventory product cost</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Discounts Deducted</p>
            <p class="mt-2 text-2xl font-extrabold text-error-700">-{{ \App\Support\Money::format($summary['total_discounts']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Vouchers & coupon impact</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Gross Profit</p>
                <span class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-xs font-bold text-success-700">
                    {{ $summary['profit_margin_percentage'] }}% Margin
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-success-700">{{ \App\Support\Money::format($summary['gross_profit']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Selling Price - COGS - Discounts</p>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        <div class="border-b border-neutral-200 px-5 py-4">
            <h2 class="text-sm font-bold text-neutral-900">Product Profitability Breakdown</h2>
            <p class="mt-0.5 text-xs text-neutral-500">Performance and profit margins per item in selected period</p>
        </div>

        @if ($products->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">No sold products match these criteria.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Product</th>
                            <th class="px-4 py-3 font-semibold">Category</th>
                            <th class="px-4 py-3 font-semibold text-right">Units Sold</th>
                            <th class="px-4 py-3 font-semibold text-right">Selling Price</th>
                            <th class="px-4 py-3 font-semibold text-right">Cost Price</th>
                            <th class="px-4 py-3 font-semibold text-right">Revenue</th>
                            <th class="px-4 py-3 font-semibold text-right">Gross Profit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($products as $row)
                            <tr class="transition hover:bg-neutral-50/80">
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-neutral-900">{{ $row->product_name }}</p>
                                    <p class="text-xs font-mono text-neutral-400">{{ $row->product_sku }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-600">
                                    {{ $row->category_name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-800 font-medium">
                                    {{ number_format($row->units_sold) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-700">
                                    {{ \App\Support\Money::format($row->selling_price) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-500">
                                    {{ \App\Support\Money::format($row->unit_cost) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold text-neutral-900">
                                    {{ \App\Support\Money::format($row->product_revenue) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-bold text-success-700">
                                    {{ \App\Support\Money::format($row->product_gross_profit) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($products->hasPages())
                <div class="border-t border-neutral-200 px-4 py-3">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </section>

</x-layouts.admin>
