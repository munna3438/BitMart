@props([
    'title' => 'Admin — BitMart',
    'heading' => null,
    'description' => null,
])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-neutral-50 text-neutral-800">
    @php
        $nav = [
            ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'grid'],
            ['route' => 'admin.orders.index', 'pattern' => 'admin.orders.*', 'label' => 'Orders', 'icon' => 'package'],
            ['route' => 'admin.products.index', 'pattern' => 'admin.products.*', 'label' => 'Products', 'icon' => 'bag'],
            ['route' => 'admin.categories.index', 'pattern' => 'admin.categories.*', 'label' => 'Categories', 'icon' => 'grid'],
            ['route' => 'admin.brands.index', 'pattern' => 'admin.brands.*', 'label' => 'Brands', 'icon' => 'tag'],
            ['route' => 'admin.coupons.index', 'pattern' => 'admin.coupons.*', 'label' => 'Coupons', 'icon' => 'receipt'],
            ['route' => 'admin.reviews.index', 'pattern' => 'admin.reviews.*', 'label' => 'Reviews', 'icon' => 'message-square'],
            ['route' => 'admin.customers.index', 'pattern' => 'admin.customers.*', 'label' => 'Customers', 'icon' => 'user'],
            ['route' => 'admin.reports.index', 'pattern' => 'admin.reports.*', 'label' => 'Reports', 'icon' => 'banknote'],
        ];
    @endphp

    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside class="border-b border-neutral-200 bg-white lg:w-60 lg:shrink-0 lg:border-b-0 lg:border-r">
            <div class="flex items-center justify-between px-4 py-4 lg:px-5">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary-700 text-white">
                        <x-icon name="bag" class="size-4" />
                    </span>
                    <span class="text-base font-extrabold tracking-tight text-neutral-900">BitMart <span class="text-primary-700">Admin</span></span>
                </a>
                <a href="{{ route('home') }}" class="text-xs font-semibold text-neutral-500 hover:text-primary-700 lg:hidden">View store</a>
            </div>

            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-col lg:overflow-visible lg:pb-5" aria-label="Admin">
                @foreach ($nav as $link)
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

            <div class="hidden border-t border-neutral-200 p-4 lg:block">
                <p class="truncate text-xs font-semibold text-neutral-900">{{ auth()->user()->name }}</p>
                <p class="mt-0.5 truncate text-xs text-neutral-500">{{ auth()->user()->email }}</p>
                <div class="mt-3 flex items-center gap-3">
                    <a href="{{ route('home') }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">Store</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-neutral-500 hover:text-error-700">Sign out</button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="border-b border-neutral-200 bg-white px-4 py-5 lg:px-8">
                <div class="mx-auto flex w-full max-w-[1280px] flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-extrabold tracking-tight text-neutral-900">{{ $heading ?? $title }}</h1>
                        @if ($description)
                            <p class="mt-1 text-sm text-neutral-500">{{ $description }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                    @endisset
                </div>
            </header>

            @include('partials.flash')

            <main class="px-4 py-6 lg:px-8">
                <div class="mx-auto w-full max-w-[1280px]">
                    @if ($errors->any())
                        <div class="mb-5 rounded-xl border border-error-200 bg-error-50 p-4 text-sm text-error-800" role="alert">
                            <p class="font-semibold">Please fix the following:</p>
                            <ul class="mt-2 list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
