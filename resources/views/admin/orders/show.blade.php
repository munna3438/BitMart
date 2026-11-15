<x-layouts.admin :heading="'Order '.$order->number" :description="'Placed '.$detail['placedAt']">
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            All orders
        </a>
    </x-slot:actions>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <div class="space-y-5">
            <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-5 py-4">
                    <h2 class="text-sm font-bold text-neutral-900">Items</h2>
                    <span class="inline-flex items-center rounded-full bg-neutral-100 px-2.5 py-1 text-[11px] font-semibold text-neutral-700">{{ $order->status->label() }}</span>
                </div>
                <div class="divide-y divide-neutral-100">
                    @foreach ($detail['lines'] as $line)
                        <div class="flex items-start justify-between gap-4 px-5 py-4">
                            <div class="flex min-w-0 items-start gap-3">
                                <x-product-thumb :icon="$line['icon']" :tint="$line['tint']" :image="$line['image']" class="size-12 shrink-0 rounded-lg" icon-class="size-6" />
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-neutral-900">{{ $line['name'] }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $line['color'] }} · {{ $line['size'] }} · Qty {{ $line['quantity'] }}</p>
                                </div>
                            </div>
                            <p class="shrink-0 text-sm font-bold tabular-nums text-neutral-900">{{ \App\Support\Money::format($line['lineTotal']) }}</p>
                        </div>
                    @endforeach
                </div>
                <dl class="space-y-2 border-t border-neutral-200 bg-neutral-50 px-5 py-4 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Subtotal</dt><dd class="font-semibold tabular-nums">{{ \App\Support\Money::format($detail['summary']['subtotal']) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Delivery</dt><dd class="font-semibold tabular-nums">{{ \App\Support\Money::format($detail['summary']['delivery']) }}</dd></div>
                    @if ($detail['summary']['discount'] > 0)
                        <div class="flex justify-between gap-3"><dt class="text-neutral-500">Discount {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</dt><dd class="font-semibold tabular-nums text-success-700">−{{ \App\Support\Money::format($detail['summary']['discount']) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3 border-t border-neutral-200 pt-2"><dt class="font-semibold text-neutral-900">Total</dt><dd class="text-base font-extrabold tabular-nums text-neutral-900">{{ \App\Support\Money::format($detail['summary']['total']) }}</dd></div>
                </dl>
            </section>

            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-neutral-900">Status history</h2>
                <ol class="mt-4 space-y-3">
                    @forelse ($order->statusHistories as $history)
                        <li class="flex items-start gap-3">
                            <span class="mt-1 flex size-6 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                                <x-icon name="check" class="size-3.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-neutral-900">{{ $history->status->label() }}</p>
                                <p class="text-xs text-neutral-500">
                                    {{ $history->created_at?->format('j M Y, g:i A') }}
                                    @if ($history->user) · {{ $history->user->name }} @endif
                                </p>
                                @if ($history->note)
                                    <p class="mt-1 text-xs text-neutral-600">{{ $history->note }}</p>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-neutral-500">No status changes recorded yet.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <div class="space-y-5">
            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-neutral-900">Update status</h2>
                @if ($transitions === [])
                    <p class="mt-3 text-sm text-neutral-500">This order is in a final state.</p>
                @else
                    <form method="POST" action="{{ route('admin.orders.status', $order->number) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="status" class="block text-xs font-semibold text-neutral-700">Next status</label>
                            <select id="status" name="status" class="mt-1.5 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
                                @foreach ($transitions as $transition)
                                    <option value="{{ $transition->value }}">{{ $transition->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="carrier" class="block text-xs font-semibold text-neutral-700">Carrier <span class="font-normal text-neutral-400">(when shipping)</span></label>
                            <input id="carrier" name="carrier" value="{{ old('carrier', $order->carrier) }}" class="mt-1.5 h-10 w-full rounded-md border border-neutral-300 px-3 text-sm" placeholder="e.g. Pathao">
                        </div>
                        <div>
                            <label for="tracking_number" class="block text-xs font-semibold text-neutral-700">Tracking number</label>
                            <input id="tracking_number" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" class="mt-1.5 h-10 w-full rounded-md border border-neutral-300 px-3 text-sm" placeholder="Optional">
                        </div>
                        <div>
                            <label for="note" class="block text-xs font-semibold text-neutral-700">Internal note</label>
                            <textarea id="note" name="note" rows="2" class="mt-1.5 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm" placeholder="Optional">{{ old('note') }}</textarea>
                        </div>
                        <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-primary-700 text-sm font-semibold text-white transition hover:bg-primary-800">Save status</button>
                    </form>
                @endif
            </section>

            <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-bold text-neutral-900">Customer</h2>
                <p class="mt-3 text-sm font-semibold text-neutral-900">{{ $order->customer_name }}</p>
                <p class="mt-1 text-xs text-neutral-500">{{ $order->customer_phone }}</p>
                <p class="text-xs text-neutral-500">{{ $order->customer_email }}</p>
                @if ($order->user_id)
                    <a href="{{ route('admin.customers.show', $order->user_id) }}" class="mt-2 inline-flex text-xs font-semibold text-primary-700 hover:text-primary-800">Open customer account</a>
                @else
                    <p class="mt-2 text-[11px] font-medium text-neutral-400">Guest checkout</p>
                @endif

                <h3 class="mt-5 text-xs font-semibold uppercase tracking-wide text-neutral-400">Delivery address</h3>
                <p class="mt-2 text-sm text-neutral-700">{{ $detail['address']['name'] }} · {{ $detail['address']['phone'] }}</p>
                <p class="mt-1 text-xs text-neutral-500">{{ $detail['address']['line'] }}</p>
                <p class="text-xs text-neutral-500">{{ $detail['address']['area'] }}</p>

                <div class="mt-5 flex items-center justify-between border-t border-neutral-100 pt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-neutral-400">Payment</h3>
                    <span @class([
                        'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                        'bg-success-50 text-success-700' => $order->payment_status === \App\Enums\PaymentStatus::Paid,
                        'bg-warning-50 text-warning-700' => $order->payment_status === \App\Enums\PaymentStatus::Pending,
                        'bg-error-50 text-error-700' => in_array($order->payment_status, [\App\Enums\PaymentStatus::Failed, \App\Enums\PaymentStatus::Cancelled], true),
                        'bg-neutral-100 text-neutral-600' => $order->payment_status === \App\Enums\PaymentStatus::Refunded,
                    ])>
                        {{ $order->payment_status->label() }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-neutral-700">Method: {{ $detail['paymentMethod'] }}</p>
                @if ($latestPayment = $order->payments->last())
                    @if ($latestPayment->paid_at)
                        <p class="mt-0.5 text-xs text-neutral-500">Paid at: {{ $latestPayment->paid_at->format('j M Y, g:i A') }}</p>
                    @endif
                    @if ($latestPayment->transaction_id)
                        <p class="mt-0.5 text-xs font-mono text-neutral-400">Trx: {{ $latestPayment->transaction_id }}</p>
                    @endif
                @endif

                <form method="POST" action="{{ route('admin.orders.payment_status', $order->number) }}" class="mt-3 space-y-2 border-t border-neutral-100 pt-3">
                    @csrf
                    @method('PATCH')
                    <label for="payment_status" class="block text-xs font-semibold text-neutral-700">Update payment status</label>
                    <div class="flex items-center gap-2">
                        <select id="payment_status" name="payment_status" class="h-9 flex-1 rounded-md border border-neutral-300 bg-white px-2.5 text-xs text-neutral-800">
                            @foreach (\App\Enums\PaymentStatus::cases() as $ps)
                                <option value="{{ $ps->value }}" @selected($order->payment_status === $ps)>{{ $ps->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="inline-flex h-9 items-center rounded-md border border-neutral-300 bg-neutral-50 px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-100">Save</button>
                    </div>
                </form>

                @if ($detail['carrier'] || $detail['trackingNumber'])
                    <div class="mt-4 border-t border-neutral-100 pt-3">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-neutral-400">Shipping</h3>
                        <p class="mt-1 text-xs text-neutral-600">{{ $detail['carrier'] }} {{ $detail['trackingNumber'] }}</p>
                    </div>
                @endif
            </section>

            @if ($order->note)
                <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                    <h2 class="text-sm font-bold text-neutral-900">Customer note</h2>
                    <p class="mt-2 text-sm text-neutral-600">{{ $order->note }}</p>
                </section>
            @endif
        </div>
    </div>

</x-layouts.admin>
