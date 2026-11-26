@php($isEdit = $product->exists)

<x-layouts.admin :heading="$isEdit ? 'Edit product' : 'New product'" :description="$isEdit ? $product->name : 'Create the product, then add size and colour variants.'">
    <x-slot:actions>
        @if ($isEdit)
            <a href="{{ route('products.show', $product->slug) }}" target="_blank" rel="noopener" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
                <x-icon name="eye" class="size-4" />
                View
            </a>
        @endif
        <a href="{{ route('admin.products.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            Products
        </a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-bold text-neutral-900">Basics</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-form-field label="Name" name="name" :value="$product->name" required />
                <x-form-field label="URL slug" name="slug" :value="$product->slug" hint="Leave blank to generate from the name." />
                <div>
                    <label for="category_id" class="block text-sm font-semibold text-neutral-900">Category <span class="text-error-700">*</span></label>
                    <select id="category_id" name="category_id" required class="mt-2 h-11 w-full rounded-md border border-neutral-300 bg-white px-3.5 text-sm">
                        <option value="">Select category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="brand_id" class="block text-sm font-semibold text-neutral-900">Brand</label>
                    <select id="brand_id" name="brand_id" class="mt-2 h-11 w-full rounded-md border border-neutral-300 bg-white px-3.5 text-sm">
                        <option value="">No brand</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id) === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-form-field label="SKU" name="sku" :value="$product->sku" required />
                <x-form-field label="Badge" name="badge" :value="$product->badge" hint="Optional, e.g. New arrival." />
                <x-form-field label="Price (৳)" name="price" type="number" :value="$product->price" required inputmode="numeric" />
                <x-form-field label="Cost price (৳)" name="cost_price" type="number" :value="$product->cost_price" inputmode="numeric" hint="Item cost for profit and business reporting." />
                <x-form-field label="Compare-at price (৳)" name="compare_at_price" type="number" :value="$product->compare_at_price" inputmode="numeric" hint="Leave blank when not on sale." />
                <x-form-field label="Delivery days" name="delivery_days" :value="$product->delivery_days" placeholder="1–3 days" />
                <x-form-field label="Delivery note" name="delivery_note" :value="$product->delivery_note" />
                <x-form-field label="Short description" name="short_description" :value="$product->short_description" span="sm:col-span-2" />
                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-semibold text-neutral-900">Description</label>
                    <textarea id="description" name="description" rows="5" class="mt-2 w-full rounded-md border border-neutral-300 px-3.5 py-2.5 text-sm">{{ old('description', $product->description) }}</textarea>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-3">
                @foreach ([
                    ['name' => 'is_active', 'label' => 'Active in store', 'checked' => $product->is_active],
                    ['name' => 'is_featured', 'label' => 'Featured', 'checked' => $product->is_featured],
                    ['name' => 'cod_available', 'label' => 'Cash on delivery', 'checked' => $product->cod_available],
                ] as $checkbox)
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-neutral-700">
                        <input type="checkbox" name="{{ $checkbox['name'] }}" value="1" @checked(old($checkbox['name'], $checkbox['checked'])) class="size-4 rounded border-neutral-300 accent-primary-700">
                        {{ $checkbox['label'] }}
                    </label>
                @endforeach
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
                {{ $isEdit ? 'Save product' : 'Create product' }}
            </button>
            @if ($isEdit)
                <button form="archive-product" type="submit" class="inline-flex h-10 items-center rounded-lg px-3 text-sm font-semibold text-error-700 transition hover:bg-error-50" onclick="return confirm('Archive this product?')">Archive</button>
            @endif
        </div>
    </form>

    @if ($isEdit)
        <form id="archive-product" method="POST" action="{{ route('admin.products.destroy', $product) }}">
            @csrf
            @method('DELETE')
        </form>

        <section class="mt-5 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
            <div class="border-b border-neutral-200 px-5 py-4">
                <h2 class="text-sm font-bold text-neutral-900">Variants & stock</h2>
                <p class="mt-0.5 text-xs text-neutral-500">Each size and colour pair has its own stock. Orders reduce these automatically.</p>
            </div>

            @if ($product->variants->isNotEmpty())
                <div class="divide-y divide-neutral-100">
                    @foreach ($product->variants as $variant)
                        <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="grid gap-3 px-5 py-4 sm:grid-cols-[1fr_1fr_1.2fr_100px_100px_auto] sm:items-end">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">Size</label>
                                <input name="size" value="{{ old('size', $variant->size) }}" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">Colour</label>
                                <input name="color" value="{{ old('color', $variant->color) }}" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">SKU</label>
                                <input name="sku" value="{{ old('sku', $variant->sku) }}" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">Price override</label>
                                <input name="price_override" type="number" value="{{ old('price_override', $variant->price_override) }}" class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">Stock</label>
                                <input name="stock" type="number" min="0" value="{{ old('stock', $variant->stock) }}" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                            </div>
                            <div class="flex items-center gap-1.5">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($variant->is_active) class="size-4 rounded border-neutral-300 accent-primary-700" aria-label="Active">
                                <button type="submit" class="inline-flex size-9 items-center justify-center rounded-md bg-primary-50 text-primary-700 transition hover:bg-primary-100" aria-label="Save variant">
                                    <x-icon name="check" class="size-4" />
                                </button>
                                <button form="delete-variant-{{ $variant->id }}" type="submit" class="inline-flex size-9 items-center justify-center rounded-md text-neutral-400 transition hover:bg-error-50 hover:text-error-700" aria-label="Delete variant" onclick="return confirm('Delete this variant?')">
                                    <x-icon name="trash" class="size-4" />
                                </button>
                            </div>
                        </form>
                        <form id="delete-variant-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endforeach
                </div>
            @else
                <p class="px-5 py-6 text-sm text-neutral-500">No variants yet — add one below so customers can buy this product.</p>
            @endif

            <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="grid gap-3 border-t border-neutral-200 bg-neutral-50 px-5 py-4 sm:grid-cols-[1fr_1fr_1.2fr_100px_100px_auto] sm:items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500">Size</label>
                    <input name="size" placeholder="M" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500">Colour</label>
                    <input name="color" placeholder="Black" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500">SKU</label>
                    <input name="sku" placeholder="SKU-M-BLK" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500">Price override</label>
                    <input name="price_override" type="number" class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-neutral-500">Stock</label>
                    <input name="stock" type="number" min="0" value="0" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                </div>
                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="1">
                    <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary-700 px-3 text-xs font-semibold text-white transition hover:bg-primary-800">
                        <x-icon name="plus" class="size-3.5" />
                        Add
                    </button>
                </div>
            </form>
        </section>
    @endif

</x-layouts.admin>
