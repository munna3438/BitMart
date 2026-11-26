<x-layouts.admin heading="Top Spenders Report" description="Highest-value customers ranked by lifetime or filtered order volume and cumulative spend.">

    @include('admin.reports.partials.nav', ['active' => 'top_spenders'])

    @include('admin.reports.partials.filters', [
        'action' => route('admin.reports.top_spenders'),
        'filters' => $filters,
        'branches' => $branches,
        'showCategory' => false,
        'showBranch' => true,
        'showDates' => true,
    ])

    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Total VIP Customers</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ number_format($summary['top_customers_count']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Customers with completed purchases</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Combined Spending</p>
            <p class="mt-2 text-2xl font-extrabold text-primary-700">{{ \App\Support\Money::format($summary['combined_spend']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Cumulative revenue from top clients</p>
        </section>

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">Average Spend / Customer</p>
            <p class="mt-2 text-2xl font-extrabold text-neutral-900">{{ \App\Support\Money::format($summary['average_customer_spend']) }}</p>
            <p class="mt-1 text-xs text-neutral-500">Client lifetime purchasing power</p>
        </section>
    </div>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        <div class="border-b border-neutral-200 px-5 py-4">
            <h2 class="text-sm font-bold text-neutral-900">VIP Customer Rankings</h2>
            <p class="mt-0.5 text-xs text-neutral-500">Sorted by cumulative money spent</p>
        </div>

        @if ($customers->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">No customers found with orders in this period.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Rank</th>
                            <th class="px-4 py-3 font-semibold">Customer</th>
                            <th class="px-4 py-3 font-semibold">Assigned Branch</th>
                            <th class="px-4 py-3 font-semibold text-right">Orders Count</th>
                            <th class="px-4 py-3 font-semibold text-right">Average / Order</th>
                            <th class="px-4 py-3 font-semibold text-right">Total Spent</th>
                            <th class="px-4 py-3 font-semibold text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($customers as $index => $customer)
                            <tr class="transition hover:bg-neutral-50/80">
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-flex size-6 items-center justify-center rounded-full text-xs font-bold',
                                        'bg-warning-100 text-warning-800' => $index === 0,
                                        'bg-neutral-100 text-neutral-700' => $index > 0,
                                    ])>
                                        {{ $customers->firstItem() + $index }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-neutral-900">{{ $customer->name }}</p>
                                    <p class="text-xs text-neutral-400">{{ $customer->email }} · {{ $customer->phone }}</p>
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-600">
                                    {{ $customer->branch?->name ?? 'Online Customer' }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold text-neutral-800">
                                    {{ number_format($customer->orders_count) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-neutral-600">
                                    {{ \App\Support\Money::format($customer->orders_count > 0 ? (int) ($customer->total_spent / $customer->orders_count) : 0) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums font-extrabold text-primary-700">
                                    {{ \App\Support\Money::format($customer->total_spent) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="inline-flex items-center text-xs font-semibold text-primary-700 hover:text-primary-800">
                                        View Profile
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($customers->hasPages())
                <div class="border-t border-neutral-200 px-4 py-3">
                    {{ $customers->links() }}
                </div>
            @endif
        @endif
    </section>

</x-layouts.admin>
