<x-layouts.app title="Categories — BitMart" description="Browse every category on BitMart — fashion, electronics, home, beauty and more.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'Categories'],
        ]" />

        <div class="mb-8 max-w-xl">
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900 sm:text-3xl">Shop by category</h1>
            <p class="mt-1.5 text-sm text-neutral-500">Find what you need across the BitMart catalogue.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($categories as $category)
                <a href="{{ route('categories.show', $category) }}" class="group flex flex-col rounded-xl border border-neutral-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-md">
                    <span class="mb-4 flex size-14 items-center justify-center overflow-hidden rounded-xl {{ $category->image ? 'border border-neutral-200 bg-neutral-50' : 'bg-primary-50 text-primary-700 transition group-hover:bg-primary-100' }}">
                        @if ($category->image)
                            <img src="{{ asset($category->image) }}" alt="{{ $category->name }}" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                        @else
                            <x-icon :name="$category->icon ?? 'grid'" class="size-6" />
                        @endif
                    </span>
                    <span class="text-base font-bold text-neutral-900">{{ $category->name }}</span>
                    <span class="mt-1 text-xs text-neutral-500">{{ $category->products_count }} {{ $category->products_count === 1 ? 'product' : 'products' }}</span>
                    <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 transition group-hover:gap-2">
                        Browse
                        <x-icon name="arrow-right" class="size-4" />
                    </span>
                </a>
            @endforeach
        </div>

        @if ($brands->isNotEmpty())
            <section class="mt-12 border-t border-neutral-200 pt-8">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-extrabold tracking-tight text-neutral-900">Shop by brand</h2>
                        <p class="mt-1 text-sm text-neutral-500">Trusted brands available on BitMart.</p>
                    </div>
                    <a href="{{ route('products.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary-700 transition hover:text-primary-800">
                        All products
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                </div>

                <div class="flex flex-wrap gap-2">
                    @foreach ($brands as $brand)
                        <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" class="inline-flex items-center gap-2 rounded-full border border-neutral-200 bg-white px-4 py-2 text-sm font-medium text-neutral-700 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-800">
                            {{ $brand->name }}
                            <span class="text-xs text-neutral-400">{{ $brand->products_count }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

</x-layouts.app>
