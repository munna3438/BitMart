<x-layouts.admin heading="Dead Stock Report" description="Active products with zero sales in the last 6 months, identifying tied-up capital and stagnant inventory.">

    @include('admin.reports.partials.nav', ['active' => 'dead_stock'])

    @include('admin.reports.partials.filters', [
        'action' => route('admin.reports.dead_stock'),
        'filters' => $filters,
        'categories' => $categories,
        'showCategory' => true,
        'showBranch' => false,
        'showDates' => false,
    ])

    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Dead Products Count</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ number_format($summary['dead_products_count']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Zero sales in the last 6 months</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Total Unsold Units</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ number_format($summary['total_dead_units']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Idle variant inventory</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Tied-Up Capital</p>
                <span class="inline-flex items-center rounded-full bg-error-50 px-2 py-0.5 text-xs font-semibold text-error-700">
                    Stagnant
                </span>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-error-700">{{ \App\Support\Money::format($summary['tied_up_capital']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Inventory cost valuation</p>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        <div class="border-b border-neutral-200 px-5 py-4">
            <h2 class="text-sm font-bold text-neutral-900">Stagnant Inventory List</h2>
            <p class="mt-0.5 text-xs text-neutral-500">Products that may require discounts, bundles, or marketing promotions</p>
        </div>

        @if ($products->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">Great news! No products meet the dead stock threshold.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Product</th>
                            <th class="px-4 py-3 font-semibold">Category</th>
                            <th class="px-4 py-3 font-semibold">Brand</th>
                            <th class="px-4 py-3 font-semibold text-right">In Stock</th>
                            <th class="px-4 py-3 font-semibold text-right">Selling Price</th>
                            <th class="px-4 py-3 font-semibold text-right">Cost Price</th>
                            <th class="px-4 py-3 font-semibold text-right">Tied Capital</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($products as $product)
                            <tr class="transition hover:bg-neutral-50/80">
                                <td class="px-4 py-3 font-semibold text-neutral-900">
                                    <p>{{ $product->name }}</p>
                                    <p class="text-xs font-mono text-neutral-400">{{ $product->sku }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-600">
                                    {{ $product->category?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-600">
                                    {{ $product->brand?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold text-neutral-800">
                                    {{ (int) $product->available_stock }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-700">
                                    {{ \App\Support\Money::format($product->price) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-500">
                                    {{ \App\Support\Money::format($product->cost_price ?: (int) ($product->price * 0.65)) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-bold text-error-700">
                                    {{ \App\Support\Money::format(((int) $product->available_stock) * ((int) ($product->cost_price ?: $product->price))) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex items-center text-xs font-semibold text-primary-700 hover:text-primary-800">
                                        Edit / Discount
                                    </a>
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
