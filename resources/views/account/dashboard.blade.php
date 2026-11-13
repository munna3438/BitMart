<x-layouts.app title="My account — BitMart" description="Manage your BitMart profile, addresses and password.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account'],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="space-y-5">
                <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <p class="text-xs font-semibold uppercase tracking-wide text-primary-700">Welcome back</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-neutral-900">{{ $user->name }}</h1>
                    <p class="mt-1.5 text-sm text-neutral-500">{{ $user->email }}</p>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <a href="{{ route('account.profile.edit') }}" class="inline-flex h-10 items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-50">
                            <x-icon name="pencil" class="size-4" />
                            Edit profile
                        </a>
                        <a href="{{ route('account.addresses.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-50">
                            <x-icon name="map-pin" class="size-4" />
                            Manage addresses
                        </a>
                        <a href="{{ route('products.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
                            Continue shopping
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </section>

                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('account.profile.edit') }}" class="group rounded-xl border border-neutral-200 bg-white p-5 transition hover:border-primary-200 hover:shadow-md">
                        <span class="flex size-10 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                            <x-icon name="user" class="size-5" />
                        </span>
                        <h2 class="mt-4 text-base font-bold text-neutral-900">Profile details</h2>
                        <p class="mt-1 text-sm text-neutral-500">Update your name, email and phone number.</p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 transition group-hover:gap-2">
                            Edit profile
                            <x-icon name="arrow-right" class="size-4" />
                        </span>
                    </a>

                    <a href="{{ route('account.addresses.index') }}" class="group rounded-xl border border-neutral-200 bg-white p-5 transition hover:border-primary-200 hover:shadow-md">
                        <span class="flex size-10 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                            <x-icon name="map-pin" class="size-5" />
                        </span>
                        <h2 class="mt-4 text-base font-bold text-neutral-900">Delivery addresses</h2>
                        <p class="mt-1 text-sm text-neutral-500">
                            {{ $user->addresses_count }} {{ $user->addresses_count === 1 ? 'address' : 'addresses' }} saved for faster checkout.
                        </p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 transition group-hover:gap-2">
                            Manage addresses
                            <x-icon name="arrow-right" class="size-4" />
                        </span>
                    </a>
                </div>

                <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-bold text-neutral-900">Default address</h2>
                        <a href="{{ route('account.addresses.index') }}" class="text-sm font-semibold text-primary-700 transition hover:text-primary-800">View all</a>
                    </div>

                    @php $default = $addresses->firstWhere('is_default', true) ?? $addresses->first(); @endphp

                    @if ($default)
                        <div class="mt-4 rounded-lg border border-neutral-200 bg-neutral-50/60 p-4 text-sm leading-relaxed text-neutral-600">
                            <p class="font-semibold text-neutral-900">{{ $default->name }} · {{ $default->phone }}</p>
                            <p class="mt-1">{{ $default->address_line }}, {{ $default->area }}, {{ $default->district }}</p>
                            @if ($default->postal_code)
                                <p class="mt-0.5 text-xs text-neutral-500">Postal code {{ $default->postal_code }}</p>
                            @endif
                        </div>
                    @else
                        <p class="mt-3 text-sm text-neutral-500">
                            No delivery address saved yet.
                            <a href="{{ route('account.addresses.index') }}" class="font-semibold text-primary-700 transition hover:text-primary-800">Add one now</a>.
                        </p>
                    @endif
                </section>
            </div>
        </div>
    </div>

</x-layouts.app>
