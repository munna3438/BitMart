@php
    $links = [
        ['route' => 'account.index', 'pattern' => 'account.index', 'label' => 'Overview', 'icon' => 'user'],
        ['route' => 'account.orders.index', 'pattern' => 'account.orders.*', 'label' => 'Orders', 'icon' => 'package'],
        ['route' => 'account.wishlist.index', 'pattern' => 'account.wishlist.*', 'label' => 'Wishlist', 'icon' => 'heart'],
        ['route' => 'account.profile.edit', 'pattern' => 'account.profile.*', 'label' => 'Profile', 'icon' => 'pencil'],
        ['route' => 'account.addresses.index', 'pattern' => 'account.addresses.*', 'label' => 'Addresses', 'icon' => 'map-pin'],
        ['route' => 'account.password.edit', 'pattern' => 'account.password.*', 'label' => 'Password', 'icon' => 'lock'],
    ];
@endphp

<nav class="flex gap-1 overflow-x-auto rounded-xl border border-neutral-200 bg-white p-2 lg:flex-col" aria-label="Account">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            @class([
                'inline-flex shrink-0 items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-semibold transition',
                'bg-primary-50 text-primary-800' => request()->routeIs($link['pattern']),
                'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' => ! request()->routeIs($link['pattern']),
            ])
        >
            <x-icon :name="$link['icon']" class="size-4.5" />
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
