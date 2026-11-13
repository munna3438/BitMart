@props([
    'action',
    'filters' => [],
    'options' => [],
    'lockedCategory' => null,
])

<form action="{{ $action }}" method="GET" class="space-y-6">
    @if (! empty($filters['sort']))
        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
    @endif

    <div>
        <label for="filter-q" class="block text-sm font-semibold text-neutral-900">Search</label>
        <input
            id="filter-q"
            type="search"
            name="q"
            value="{{ $filters['q'] ?? '' }}"
            placeholder="Search products"
            class="mt-2 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30"
        >
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-neutral-900">Category</legend>
        @if ($lockedCategory)
            <input type="hidden" name="category" value="{{ $lockedCategory->slug }}">
            <p class="mt-2 rounded-md bg-primary-50 px-3 py-2 text-sm font-medium text-primary-800">{{ $lockedCategory->name }}</p>
        @else
            <div class="mt-2 space-y-2">
                <label class="flex items-center gap-2 text-sm text-neutral-600">
                    <input type="radio" name="category" value="" @checked(empty($filters['category'])) class="size-4 accent-primary-700">
                    All categories
                </label>
                @foreach ($options['categories'] ?? [] as $category)
                    <label class="flex items-center justify-between gap-2 text-sm text-neutral-600">
                        <span class="flex items-center gap-2">
                            <input type="radio" name="category" value="{{ $category->slug }}" @checked(($filters['category'] ?? '') === $category->slug) class="size-4 accent-primary-700">
                            {{ $category->name }}
                        </span>
                        <span class="text-xs text-neutral-400">{{ $category->products_count }}</span>
                    </label>
                @endforeach
            </div>
        @endif
    </fieldset>

    <div>
        <label for="filter-brand" class="block text-sm font-semibold text-neutral-900">Brand</label>
        <select id="filter-brand" name="brand" class="mt-2 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm text-neutral-800 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30">
            <option value="">All brands</option>
            @foreach ($options['brands'] ?? [] as $brand)
                <option value="{{ $brand->slug }}" @selected(($filters['brand'] ?? '') === $brand->slug)>{{ $brand->name }}</option>
            @endforeach
        </select>
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-neutral-900">Price</legend>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <input
                type="number"
                name="min_price"
                value="{{ $filters['min_price'] ?? '' }}"
                min="0"
                placeholder="Min"
                aria-label="Minimum price"
                class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30"
            >
            <input
                type="number"
                name="max_price"
                value="{{ $filters['max_price'] ?? '' }}"
                min="0"
                placeholder="Max"
                aria-label="Maximum price"
                class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30"
            >
        </div>
    </fieldset>

    <div>
        <label for="filter-rating" class="block text-sm font-semibold text-neutral-900">Rating</label>
        <select id="filter-rating" name="rating" class="mt-2 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm text-neutral-800 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30">
            <option value="">Any rating</option>
            <option value="4" @selected(($filters['rating'] ?? '') == 4)>4★ and up</option>
            <option value="3" @selected(($filters['rating'] ?? '') == 3)>3★ and up</option>
        </select>
    </div>

    <label class="flex cursor-pointer items-center gap-2 text-sm text-neutral-600">
        <input type="checkbox" name="in_stock" value="1" @checked(! empty($filters['in_stock'])) class="size-4 rounded accent-primary-700">
        In stock only
    </label>

    <div class="flex flex-col gap-2">
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-md bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
            Apply filters
        </button>
        <a href="{{ $action }}" class="inline-flex h-10 items-center justify-center text-sm font-semibold text-neutral-500 transition hover:text-primary-700">
            Clear filters
        </a>
    </div>
</form>
