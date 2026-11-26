<x-layouts.app title="Order {{ $order['number'] }} — BitMart" description="View your BitMart order details and delivery progress.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account', 'href' => route('account.index')],
            ['label' => 'Orders', 'href' => route('account.orders.index')],
            ['label' => $order['number']],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="space-y-5">
                <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Order</p>
                            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-neutral-900">{{ $order['number'] }}</h1>
                            <p class="mt-1.5 text-sm text-neutral-500">Placed {{ $order['placedAt'] }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-1 text-[11px] font-semibold text-primary-800">
                            <x-icon name="package" class="mr-1 size-3" />{{ $order['status'] }}
                        </span>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('orders.invoice', $order['number']) }}" target="_blank" class="inline-flex h-10 items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-800 transition hover:bg-neutral-50 shadow-2xs">
                            <x-icon name="printer" class="size-4 text-neutral-600" />
                            Invoice
                        </a>
                        @if ($order['canRetryPayment'])
                            <form method="POST" action="{{ route('orders.pay', $order['number']) }}">
                                @csrf
                                <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
                                    <x-icon name="lock" class="size-4" />
                                    Complete payment
                                </button>
                            </form>
                        @endif
                        @if ($order['canCancel'])
                            <form method="POST" action="{{ route('account.orders.cancel', $order['number']) }}" onsubmit="return confirm('Cancel this order? Reserved stock will be released.');">
                                @csrf
                                <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-lg border border-error-300 bg-white px-4 text-sm font-semibold text-error-700 transition hover:bg-error-50">
                                    <x-icon name="x" class="size-4" />
                                    Cancel order
                                </button>
                            </form>
                        @endif
                    </div>

                    @if ($order['note'])
                        <p class="mt-4 rounded-lg bg-neutral-50 p-3 text-sm text-neutral-600">{{ $order['note'] }}</p>
                    @endif
                </section>

                <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                    <div class="space-y-5">
                        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                            <h2 class="text-base font-bold text-neutral-900">Order progress</h2>
                            <ol class="mt-5">
                                @foreach ($order['timeline'] as $step)
                                    <li class="relative flex gap-3 {{ $loop->last ? '' : 'pb-5' }}">
                                        @unless ($loop->last)
                                            <span class="absolute bottom-0 left-[13px] top-7 w-px bg-neutral-200" aria-hidden="true"></span>
                                        @endunless
                                        <span class="relative z-10 flex size-7 shrink-0 items-center justify-center rounded-full {{ $step['done'] ? 'bg-primary-700 text-white' : 'border-2 border-neutral-300 bg-white text-neutral-400' }}">
                                            @if ($step['done'])
                                                <x-icon name="check" class="size-3.5" />
                                            @else
                                                <span class="size-1.5 rounded-full bg-neutral-300"></span>
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold {{ $step['done'] ? 'text-neutral-900' : 'text-neutral-500' }}">{{ $step['label'] }}</p>
                                            <p class="mt-0.5 text-xs text-neutral-500">{{ $step['at'] }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                            <div class="mt-5 flex items-start gap-2.5 rounded-lg bg-primary-50 p-4 text-sm text-primary-900">
                                <x-icon name="truck" class="mt-0.5 size-4.5 shrink-0 text-primary-700" />
                                <span>Expected delivery <strong>{{ $order['eta'] }}</strong>.</span>
                            </div>
                        </section>

                        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                            <h2 class="text-base font-bold text-neutral-900">Items</h2>
                            <ul class="mt-4 divide-y divide-neutral-100">
                                @foreach ($order['lines'] as $line)
                                    <li class="flex items-center gap-4 py-3 first:pt-0 last:pb-0">
                                        <x-product-thumb :icon="$line['icon']" :image="$line['image'] ?? null" :tint="$line['tint']" class="size-14 rounded-lg" icon-class="size-6" />
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('products.show', $line['slug']) }}" class="line-clamp-1 text-sm font-medium text-neutral-900 transition hover:text-primary-700">{{ $line['name'] }}</a>
                                            <p class="mt-0.5 text-xs text-neutral-500">Size {{ $line['size'] }} · {{ $line['color'] }} · Qty {{ $line['quantity'] }}</p>
                                        </div>
                                        <span class="shrink-0 text-sm font-semibold tabular-nums text-neutral-900">৳{{ number_format($line['lineTotal']) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    </div>

                    <div class="space-y-4">
                        <x-order-summary :lines="$order['lines']" :summary="$order['summary']" title="Order summary" :show-items="false" />

                        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                            <div class="flex items-center gap-2 text-sm font-bold text-neutral-900">
                                <x-icon name="map-pin" class="size-4 text-primary-700" />
                                Delivery address
                            </div>
                            <address class="mt-3 text-sm not-italic leading-relaxed text-neutral-600">
                                <span class="block font-semibold text-neutral-900">{{ $order['address']['name'] }}</span>
                                {{ $order['address']['line'] }}<br>
                                {{ $order['address']['area'] }}<br>
                                {{ $order['address']['phone'] }}
                            </address>
                        </section>

                        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                            <div class="flex items-center gap-2 text-sm font-bold text-neutral-900">
                                <x-icon name="shield-check" class="size-4 text-primary-700" />
                                Payment
                            </div>
                            <dl class="mt-3 space-y-2 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-neutral-500">Method</dt>
                                    <dd class="font-medium text-neutral-900">{{ $order['paymentMethod'] }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-neutral-500">Status</dt>
                                    <dd class="font-medium text-neutral-900">{{ $order['paymentStatus'] }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-neutral-500">Total</dt>
                                    <dd class="font-bold tabular-nums text-neutral-900">৳{{ number_format($order['summary']['total']) }}</dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-layouts.app>
