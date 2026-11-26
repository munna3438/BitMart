<x-layouts.admin heading="Dashboard" description="Store performance, live sales KPIs, and activity at a glance.">
    <x-slot:actions>
        <a href="{{ route('admin.reports.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="banknote" class="size-4" />
            Business Reports
        </a>
        <a href="{{ route('admin.dashboard', ['refresh' => 1]) }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary-700 px-3.5 text-xs font-semibold text-white transition hover:bg-primary-800">
            <x-icon name="sparkles" class="size-4" />
            Refresh Metrics
        </a>
    </x-slot:actions>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        @foreach ([
            ['label' => 'Revenue today', 'value' => \App\Support\Money::format($stats['revenueToday']), 'sub' => 'Today', 'icon' => 'banknote'],
            ['label' => 'Monthly Sales', 'value' => \App\Support\Money::format($stats['revenueMonth']), 'sub' => $stats['ordersMonth'].' this month', 'icon' => 'trending-up'],
            ['label' => 'Estimated Profit', 'value' => \App\Support\Money::format($stats['estimatedMonthlyProfit']), 'sub' => 'Sales - COGS', 'icon' => 'receipt'],
            ['label' => 'Orders today', 'value' => number_format($stats['ordersToday']), 'sub' => 'Placed today', 'icon' => 'package'],
            ['label' => 'Pending orders', 'value' => number_format($stats['pendingOrders']), 'sub' => $stats['processingOrders'].' processing', 'icon' => 'clock'],
            ['label' => 'Low stock variants', 'value' => number_format($stats['lowStock']), 'sub' => 'Stock < 5', 'icon' => 'circle-alert'],
        ] as $card)
            <section class="rounded-xl border border-neutral-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                        <x-icon :name="$card['icon']" class="size-4" />
                    </span>
                    <span class="text-[10px] font-semibold uppercase tracking-wide text-neutral-400 text-right">{{ $card['label'] }}</span>
                </div>
                <p class="mt-3 text-xl font-extrabold tracking-tight text-neutral-900 truncate">{{ $card['value'] }}</p>
                <p class="mt-0.5 text-[11px] text-neutral-500 truncate">{{ $card['sub'] }}</p>
            </section>
        @endforeach
    </div>

    @if (! empty($lowStockAlert))
        <div class="mt-5 rounded-xl border border-warning-200 bg-warning-50 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-icon name="circle-alert" class="size-4.5 text-warning-700" />
                    <h3 class="text-sm font-bold text-warning-900">Low Stock Alert (Stock &lt; 5 Units)</h3>
                </div>
                <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-warning-800 hover:underline">Manage Catalog &rarr;</a>
            </div>
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (array_slice($lowStockAlert, 0, 6) as $item)
                    <div class="flex items-center justify-between rounded-lg border border-warning-200/60 bg-white px-3 py-2 text-xs">
                        <span class="font-medium text-neutral-800 truncate mr-2">{{ $item['name'] }}</span>
                        <span class="shrink-0 font-bold text-error-700 tabular-nums">{{ $item['stock'] }} left</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <h2 class="text-sm font-bold text-neutral-900">Recent orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">View all</a>
            </div>

            @if ($recentOrders->isEmpty())
                <p class="px-5 py-8 text-sm text-neutral-500">No orders yet.</p>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($recentOrders as $order)
                        <a href="{{ route('admin.orders.show', $order->number) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-neutral-50">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-neutral-900">{{ $order->number }}</p>
                                <p class="mt-0.5 truncate text-xs text-neutral-500">{{ $order->customer_name }} · {{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <span class="text-sm font-bold tabular-nums text-neutral-900">{{ \App\Support\Money::format($order->total) }}</span>
                                <span class="inline-flex items-center rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-600">{{ $order->status->label() }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                <h2 class="text-sm font-bold text-neutral-900">Reviews to moderate</h2>
                <a href="{{ route('admin.reviews.index', ['status' => 'pending']) }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">View all</a>
            </div>

            @if ($pendingReviews->isEmpty())
                <p class="px-5 py-8 text-sm text-neutral-500">Nothing waiting for review.</p>
            @else
                <div class="divide-y divide-neutral-100">
                    @foreach ($pendingReviews as $review)
                        <div class="px-5 py-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-semibold text-neutral-900">{{ $review->product?->name }}</p>
                                <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-warning-700">
                                    <x-icon name="star" filled class="size-3" />{{ $review->rating }}
                                </span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs text-neutral-500">{{ $review->title ?: $review->body }}</p>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-[11px] text-neutral-400">by {{ $review->user?->name }}</span>
                                <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-[11px] font-semibold text-primary-700 hover:text-primary-800">Approve</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

</x-layouts.admin>
