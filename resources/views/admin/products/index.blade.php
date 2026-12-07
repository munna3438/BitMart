<x-layouts.admin heading="Products" description="Manage the catalog, variants and stock.">
    <x-slot:actions>
        <a href="{{ route('admin.products.create') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary-700 px-3.5 text-xs font-semibold text-white transition hover:bg-primary-800">
            <x-icon name="plus" class="size-4" />
            New product
        </a>
    </x-slot:actions>

    <form method="GET" action="{{ route('admin.products.index') }}" class="mb-5 grid gap-3 rounded-xl border border-neutral-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_200px_160px_auto]">
        <div>
            <label for="q" class="sr-only">Search products</label>
            <input id="q" name="q" value="{{ $filters['q'] }}" placeholder="Search name or SKU" class="h-10 w-full rounded-md border border-neutral-300 px-3.5 text-sm">
        </div>
        <select name="category" aria-label="Category" class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Status" class="h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
            <option value="">Any status</option>
            <option value="active" @selected($filters['status'] === 'active')>Active</option>
            <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
        </select>
        <div class="flex items-center gap-2">
            <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">Filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.products.index') }}" class="text-xs font-semibold text-neutral-500 hover:text-neutral-800">Clear</a>
            @endif
        </div>
    </form>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        @if ($products->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">No products found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Product</th>
                            <th class="px-4 py-3 font-semibold">Category</th>
                            <th class="px-4 py-3 font-semibold">Price</th>
                            <th class="px-4 py-3 font-semibold">Stock</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($products as $product)
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <x-product-thumb :icon="$product->icon ?? 'bag'" :image="$product->image" :tint="$product->tint ?? 'primary'" class="size-11 rounded-lg border border-neutral-200" icon-class="size-5" />
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-neutral-900 hover:text-primary-700">{{ $product->name }}</a>
                                            <p class="text-xs text-neutral-500">{{ $product->sku }}@if ($product->brand) · {{ $product->brand->name }}@endif</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-neutral-600">{{ $product->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3 font-semibold tabular-nums text-neutral-900">{{ \App\Support\Money::format($product->price) }}</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'font-semibold tabular-nums',
                                        'text-error-700' => (int) $product->available_stock <= 5,
                                        'text-neutral-700' => (int) $product->available_stock > 5,
                                    ])>{{ (int) $product->available_stock }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                        'bg-success-50 text-success-700' => $product->is_active,
                                        'bg-neutral-100 text-neutral-500' => ! $product->is_active,
                                    ])>{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-5">{{ $products->links() }}</div>

</x-layouts.admin>
