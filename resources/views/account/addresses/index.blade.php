<x-layouts.app title="Addresses — BitMart" description="Manage your saved BitMart delivery addresses.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account', 'href' => route('account.index')],
            ['label' => 'Addresses'],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="space-y-5">
                <div class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <h1 class="text-xl font-extrabold tracking-tight text-neutral-900">Delivery addresses</h1>
                    <p class="mt-1.5 text-sm text-neutral-500">Save addresses to make checkout faster.</p>

                    <div class="mt-6">
                        <x-address-form :action="route('account.addresses.store')" :districts="$districts" submit-label="Add address" />
                    </div>
                </div>

                @forelse ($addresses as $address)
                    <article class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-neutral-900">{{ $address->label ?: 'Delivery address' }}</h2>
                                    @if ($address->is_default)
                                        <span class="inline-flex items-center rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-semibold text-primary-800">Default</span>
                                    @endif
                                </div>
                                <p class="mt-2 text-sm font-medium text-neutral-800">{{ $address->name }} · {{ $address->phone }}</p>
                                <p class="mt-1 text-sm text-neutral-600">{{ $address->address_line }}, {{ $address->area }}, {{ $address->district }}</p>
                                @if ($address->postal_code)
                                    <p class="mt-0.5 text-xs text-neutral-500">Postal code {{ $address->postal_code }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-1">
                                @unless ($address->is_default)
                                    <form method="POST" action="{{ route('account.addresses.default', $address) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex h-9 items-center rounded-md px-3 text-xs font-semibold text-primary-700 transition hover:bg-primary-50">Set default</button>
                                    </form>
                                @endunless

                                <form method="POST" action="{{ route('account.addresses.destroy', $address) }}" onsubmit="return confirm('Remove this address?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex size-9 items-center justify-center rounded-md text-neutral-400 transition hover:bg-error-50 hover:text-error-700" aria-label="Remove address">
                                        <x-icon name="trash" class="size-4" />
                                    </button>
                                </form>
                            </div>
                        </div>

                        <details class="mt-4 border-t border-neutral-200 pt-4">
                            <summary class="inline-flex cursor-pointer items-center gap-1.5 text-sm font-semibold text-primary-700 transition hover:text-primary-800">
                                <x-icon name="pencil" class="size-4" />
                                Edit address
                            </summary>
                            <div class="mt-4">
                                <x-address-form
                                    :action="route('account.addresses.update', $address)"
                                    method="PATCH"
                                    :address="$address"
                                    :districts="$districts"
                                    submit-label="Update address"
                                />
                            </div>
                        </details>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-neutral-300 bg-white p-8 text-center">
                        <span class="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <x-icon name="map-pin" class="size-6" />
                        </span>
                        <h2 class="text-base font-bold text-neutral-900">No saved addresses</h2>
                        <p class="mt-1 text-sm text-neutral-500">Add your first delivery address above.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</x-layouts.app>
