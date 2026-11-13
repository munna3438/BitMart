<x-layouts.admin :heading="$customer->name" :description="$customer->email">
    <x-slot:actions>
        <a href="{{ route('admin.customers.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            Customers
        </a>
    </x-slot:actions>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="space-y-5">
            <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
                <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
                    <h2 class="text-sm font-bold text-neutral-900">Orders</h2>
                    <span class="text-xs text-neutral-500">{{ \App\Support\Money::format($lifetimeSpend) }} lifetime spend</span>
                </div>

                @if ($orders->isEmpty())
                    <p class="px-5 py-8 text-sm text-neutral-500">No orders yet.</p>
                @else
                    <div class="divide-y divide-neutral-100">
                        @foreach ($orders as $order)
                            <a href="{{ route('admin.orders.show', $order->number) }}" class="flex items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-neutral-50">
                                <div>
                                    <p class="text-sm font-semibold text-neutral-900">{{ $order->number }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }} · {{ ($order->placed_at ?? $order->created_at)?->format('j M Y') }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-bold tabular-nums text-neutral-900">{{ \App\Support\Money::format($order->total) }}</span>
                                    <span class="inline-flex items-center rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-600">{{ $order->status->label() }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-neutral-900">Reviews</h2>
                @if ($customer->reviews->isEmpty())
                    <p class="mt-3 text-sm text-neutral-500">No reviews written.</p>
                @else
                    <div class="mt-3 divide-y divide-neutral-100">
                        @foreach ($customer->reviews as $review)
                            <div class="py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-neutral-900">{{ $review->product?->name }}</p>
                                    <span class="inline-flex items-center gap-0.5 text-xs font-semibold text-warning-700">
                                        <x-icon name="star" filled class="size-3" />{{ $review->rating }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-neutral-600">{{ $review->title ?: $review->body }}</p>
                                <span class="mt-1 inline-flex text-[11px] font-semibold text-neutral-400">{{ $review->status->label() }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-5">
            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-neutral-900">Contact</h2>
                <p class="mt-3 text-sm text-neutral-700">{{ $customer->phone ?? 'No phone saved' }}</p>
                <p class="text-sm text-neutral-700">{{ $customer->email }}</p>
                <p class="mt-2 text-xs text-neutral-500">Joined {{ $customer->created_at?->format('j F Y') }}</p>
            </section>

            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-neutral-900">Saved addresses</h2>
                @if ($customer->addresses->isEmpty())
                    <p class="mt-3 text-sm text-neutral-500">No saved addresses.</p>
                @else
                    <div class="mt-3 space-y-3">
                        @foreach ($customer->addresses as $address)
                            <div class="rounded-lg border border-neutral-200 p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-semibold text-neutral-900">{{ $address->label ?: 'Address' }}</p>
                                    @if ($address->is_default)
                                        <span class="text-[10px] font-semibold text-primary-700">Default</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-neutral-600">{{ $address->name }} · {{ $address->phone }}</p>
                                <p class="text-xs text-neutral-500">{{ $address->address_line }}, {{ $address->area }}, {{ $address->district }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    <div class="mt-5">{{ $orders->links() }}</div>

</x-layouts.admin>
