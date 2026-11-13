@php
    $action = $category ? route('categories.show', $category) : route('products.index');
    $breadcrumb = [['label' => 'Home', 'href' => route('home')]];
    if ($category) {
        $breadcrumb[] = ['label' => 'Categories', 'href' => route('categories.index')];
        $breadcrumb[] = ['label' => $category->name];
    } else {
        $breadcrumb[] = ['label' => 'All products'];
    }
@endphp

<x-layouts.app :title="$heading.' — BitMart'" description="Browse products on BitMart with filters for category, brand, price and rating.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="$breadcrumb" />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900 sm:text-3xl">{{ $heading }}</h1>
                <p class="mt-1.5 text-sm text-neutral-500">
                    {{ number_format($products->total()) }} {{ $products->total() === 1 ? 'product' : 'products' }} found
                </p>
            </div>

            <form action="{{ $action }}" method="GET" class="flex items-center gap-2">
                @foreach (['q', 'category', 'brand', 'min_price', 'max_price', 'rating', 'in_stock'] as $key)
                    @if (! empty($filters[$key]))
                        <input type="hidden" name="{{ $key }}" value="{{ $filters[$key] }}">
                    @endif
                @endforeach
                <label for="sort" class="text-sm font-medium text-neutral-500">Sort</label>
                <select
                    id="sort"
                    name="sort"
                    data-sort-select
                    class="h-10 rounded-md border border-neutral-300 bg-white px-3 pr-8 text-sm font-medium text-neutral-800 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30"
                >
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'relevance') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="h-10 rounded-md bg-primary-700 px-4 text-sm font-semibold text-white">Sort</button>
                </noscript>
            </form>
        </div>

        <div class="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)] lg:gap-8">

            <aside class="hidden lg:block">
                <div class="sticky top-24 rounded-xl border border-neutral-200 bg-white p-5">
                    <h2 class="mb-5 text-base font-bold text-neutral-900">Filters</h2>
                    <x-catalog-filters :action="$action" :filters="$filters" :options="$options" :locked-category="$category" />
                </div>
            </aside>

            <div>
                <details class="mb-4 rounded-xl border border-neutral-200 bg-white lg:hidden">
                    <summary class="flex cursor-pointer items-center justify-between px-4 py-3 text-sm font-semibold text-neutral-900">
                        Filters
                        <x-icon name="chevron-down" class="size-4 text-neutral-400" />
                    </summary>
                    <div class="border-t border-neutral-200 p-4">
                        <x-catalog-filters :action="$action" :filters="$filters" :options="$options" :locked-category="$category" />
                    </div>
                </details>

                @if ($products->isEmpty())
                    <div class="rounded-xl border border-dashed border-neutral-300 bg-white p-10 text-center">
                        <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                            <x-icon name="search" class="size-7" />
                        </span>
                        <h2 class="text-lg font-bold text-neutral-900">No products match these filters</h2>
                        <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-neutral-500">
                            Try removing a filter or searching for something else.
                        </p>
                        <a href="{{ $action }}" class="mt-6 inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary-700 px-6 text-sm font-semibold text-white transition hover:bg-primary-800">
                            Clear filters
                            <x-icon name="arrow-right" class="size-4" />
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                        @foreach ($products as $product)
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
                                :label="$product->label"
                                :available="$product->available"
                            />
                        @endforeach
                    </div>

                    <div class="mt-8">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

</x-layouts.app>
