<x-layouts.admin heading="Orders" description="Search, filter and move orders through fulfilment.">

    <form method="GET" action="{{ route('admin.orders.index') }}" class="mb-5 grid gap-3 rounded-xl border border-neutral-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_180px_180px_auto]">
        <div>
            <label for="q" class="sr-only">Search orders</label>
            <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Order number, name, phone or email" class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3.5 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30">
        </div>
        <div>
            <label for="status" class="sr-only">Order status</label>
            <select id="status" name="status" class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="payment_status" class="sr-only">Payment status</label>
            <select id="payment_status" name="payment_status" class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
                <option value="">All payments</option>
                @foreach (\App\Enums\PaymentStatus::cases() as $paymentStatus)
                    <option value="{{ $paymentStatus->value }}" @selected(($filters['payment_status'] ?? '') === $paymentStatus->value)>{{ $paymentStatus->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-neutral-500 hover:text-neutral-800">Clear</a>
            @endif
        </div>
    </form>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        @if ($orders->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">No orders match these filters.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Order</th>
                            <th class="px-4 py-3 font-semibold">Customer</th>
                            <th class="px-4 py-3 font-semibold">Items</th>
                            <th class="px-4 py-3 font-semibold">Total</th>
                            <th class="px-4 py-3 font-semibold">Payment</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Placed</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($orders as $order)
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.orders.show', $order->number) }}" class="font-semibold text-primary-700 hover:text-primary-800">{{ $order->number }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-neutral-900">{{ $order->customer_name }}</p>
                                    <p class="text-xs text-neutral-500">{{ $order->customer_phone }}</p>
                                </td>
                                <td class="px-4 py-3 text-neutral-600">{{ $order->items_count }}</td>
                                <td class="px-4 py-3 font-semibold tabular-nums text-neutral-900">{{ \App\Support\Money::format($order->total) }}</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                        'bg-success-50 text-success-700' => $order->payment_status === \App\Enums\PaymentStatus::Paid,
                                        'bg-error-50 text-error-700' => in_array($order->payment_status, [\App\Enums\PaymentStatus::Failed, \App\Enums\PaymentStatus::Cancelled], true),
                                        'bg-neutral-100 text-neutral-600' => ! in_array($order->payment_status, [\App\Enums\PaymentStatus::Paid, \App\Enums\PaymentStatus::Failed, \App\Enums\PaymentStatus::Cancelled], true),
                                    ])>{{ $order->payment_status->label() }}</span>
                                    <p class="mt-1 text-[11px] text-neutral-400">{{ $order->payment_method?->label() }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-700">{{ $order->status->label() }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-neutral-500">{{ ($order->placed_at ?? $order->created_at)?->format('j M Y, g:i A') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.orders.show', $order->number) }}" class="inline-flex size-8 items-center justify-center rounded-md text-neutral-400 transition hover:bg-primary-50 hover:text-primary-700" aria-label="Open order">
                                        <x-icon name="chevron-right" class="size-4" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-5">{{ $orders->links() }}</div>

</x-layouts.admin>
