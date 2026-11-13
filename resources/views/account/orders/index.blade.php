<x-layouts.app title="My orders — BitMart" description="Track and manage your BitMart orders.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account', 'href' => route('account.index')],
            ['label' => 'Orders'],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="space-y-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">My orders</h1>
                        <p class="mt-1.5 text-sm text-neutral-500">Track delivery, retry payments and cancel eligible orders.</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-50">
                        Continue shopping
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>

                @if ($orders->isEmpty())
                    <section class="rounded-xl border border-neutral-200 bg-white p-8 text-center shadow-xs">
                        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <x-icon name="package" class="size-6" />
                        </span>
                        <h2 class="mt-4 text-base font-bold text-neutral-900">No orders yet</h2>
                        <p class="mx-auto mt-1.5 max-w-sm text-sm text-neutral-500">When you place an order it will show up here with its delivery progress.</p>
                        <a href="{{ route('products.index') }}" class="mt-5 inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
                            Start shopping
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </section>
                @else
                    <div class="space-y-3">
                        @foreach ($orders as $order)
                            <a href="{{ route('account.orders.show', $order->number) }}" class="group block rounded-xl border border-neutral-200 bg-white p-5 shadow-xs transition hover:border-primary-200 hover:shadow-md">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Order {{ $order->number }}</p>
                                        <p class="mt-1 text-base font-bold text-neutral-900">{{ $order->items_count }} {{ $order->items_count === 1 ? 'item' : 'items' }} · ৳{{ number_format($order->total) }}</p>
                                        <p class="mt-1 text-xs text-neutral-500">Placed {{ $order->placed_at?->format('j F Y, g:i A') ?? $order->created_at?->format('j F Y, g:i A') }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span @class([
                                            'inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold',
                                            'bg-success-50 text-success-700' => $order->status === \App\Enums\OrderStatus::Delivered,
                                            'bg-error-50 text-error-700' => in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Returned], true),
                                            'bg-primary-50 text-primary-800' => ! in_array($order->status, [\App\Enums\OrderStatus::Delivered, \App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Returned], true),
                                        ])>{{ $order->status->label() }}</span>
                                        <span class="inline-flex items-center rounded-full bg-neutral-100 px-2.5 py-1 text-[11px] font-semibold text-neutral-600">{{ $order->payment_status->label() }}</span>
                                        <x-icon name="chevron-right" class="size-4 text-neutral-400 transition group-hover:translate-x-0.5 group-hover:text-primary-700" />
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    {{ $orders->links() }}
                @endif
            </div>
        </div>
    </div>

</x-layouts.app>
