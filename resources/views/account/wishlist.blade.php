<x-layouts.app title="My wishlist — BitMart" description="Products you saved for later at BitMart.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account', 'href' => route('account.index')],
            ['label' => 'Wishlist'],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="space-y-5">
                <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-primary-700">Saved for later</p>
                            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-neutral-900">My wishlist</h1>
                            <p class="mt-1.5 text-sm text-neutral-500">
                                {{ $products->count() }} {{ \Illuminate\Support\Str::plural('item', $products->count()) }} saved.
                            </p>
                        </div>
                        <a href="{{ route('products.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
                            Continue shopping
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                </section>

                @if ($products->isEmpty())
                    <section class="rounded-xl border border-dashed border-neutral-300 bg-white p-10 text-center">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-neutral-100 text-neutral-500">
                            <x-icon name="heart" class="size-7" />
                        </span>
                        <h2 class="mt-4 text-base font-bold text-neutral-900">Your wishlist is empty</h2>
                        <p class="mt-1 text-sm text-neutral-500">Tap the heart on any product to save it here.</p>
                        <a href="{{ route('products.index') }}" class="mt-5 inline-flex h-10 items-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
                            Browse products
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </section>
                @else
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($products as $product)
                            <div data-wishlist-card>
                                <x-product-card
                                    :href="route('products.show', $product->slug)"
                                    :name="$product->name"
                                    :slug="$product->slug"
                                    :price="$product->price"
                                    :original-price="$product->originalPrice"
                                    :rating="$product->rating"
                                    :reviews="$product->reviews"
                                    :icon="$product->icon"
                                    :image="$product->image"
                                    :tint="$product->tint"
                                    :available="$product->available"
                                />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

</x-layouts.app>
