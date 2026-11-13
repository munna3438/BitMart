<x-layouts.admin heading="Dashboard" description="Today’s store activity at a glance.">

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Revenue today', 'value' => \App\Support\Money::format($stats['revenueToday']), 'icon' => 'banknote', 'tone' => 'primary'],
            ['label' => 'Orders today', 'value' => number_format($stats['ordersToday']), 'icon' => 'package', 'tone' => 'neutral'],
            ['label' => 'Pending orders', 'value' => number_format($stats['pendingOrders']), 'icon' => 'clock', 'tone' => 'warning'],
            ['label' => 'Low stock variants', 'value' => number_format($stats['lowStock']), 'icon' => 'circle-alert', 'tone' => 'error'],
        ] as $card)
            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                        <x-icon :name="$card['icon']" class="size-4.5" />
                    </span>
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-neutral-400">{{ $card['label'] }}</span>
                </div>
                <p class="mt-4 text-2xl font-extrabold tracking-tight text-neutral-900">{{ $card['value'] }}</p>
            </section>
        @endforeach
    </div>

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
