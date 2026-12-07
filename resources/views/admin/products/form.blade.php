@php
    $isEdit = $product->exists;
    $existingImages = $isEdit ? $product->images : collect();
    $primaryImage = $existingImages->firstWhere('is_primary', true) ?? $existingImages->first();
    $colorPresets = \App\Support\ColorPalette::presets();
    $colorLookup = \App\Support\ColorPalette::lookupMap();
@endphp

<x-layouts.admin :heading="$isEdit ? 'Edit product' : 'New product'" :description="$isEdit ? $product->name : 'Upload product photos, set details, then add size and colour variants.'">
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

    <form method="POST" action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        {{-- Product images --}}
        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-neutral-900">Product images</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">Upload a main photo and optional sub-images for the product gallery. JPG, PNG, WebP up to 5 MB each.</p>
                </div>
            </div>

            <div class="mt-4 grid gap-5 lg:grid-cols-2">
                {{-- Primary image --}}
                <div class="rounded-lg border border-neutral-200 bg-neutral-50/60 p-4">
                    <label for="primary_image" class="block text-xs font-semibold uppercase tracking-wide text-neutral-700">
                        Main image {{ $isEdit && $primaryImage ? '(replace)' : '' }}
                    </label>
                    <div class="mt-3 flex items-center gap-4">
                        <div data-primary-preview-box class="flex h-24 w-32 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-neutral-200 bg-white text-neutral-400">
                            @if ($isEdit && $primaryImage)
                                <img src="{{ asset($primaryImage->path) }}" alt="{{ $product->name }}" class="h-full w-full object-cover" data-primary-preview-img>
                            @else
                                <img src="" alt="" class="hidden h-full w-full object-cover" data-primary-preview-img>
                                <x-icon name="image" class="size-7" data-primary-preview-icon />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <input
                                id="primary_image"
                                name="primary_image"
                                type="file"
                                accept="image/jpeg,image/png,image/webp,image/avif"
                                data-primary-image-input
                                class="block w-full text-xs text-neutral-600 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-neutral-300 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-neutral-700 hover:file:bg-neutral-50"
                            >
                            <p class="mt-1.5 text-[11px] text-neutral-500" data-primary-file-name>
                                {{ $isEdit && $primaryImage ? 'Currently showing the primary photo. Upload a new file to replace it.' : 'Shown on product cards, search results and as the first gallery photo.' }}
                            </p>
                            @error('primary_image')
                                <p class="mt-1 text-xs font-medium text-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Sub images --}}
                <div class="rounded-lg border border-neutral-200 bg-neutral-50/60 p-4">
                    <label for="sub_images" class="block text-xs font-semibold uppercase tracking-wide text-neutral-700">
                        Sub-images (gallery)
                    </label>
                    <div class="mt-3">
                        <input
                            id="sub_images"
                            name="images[]"
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp,image/avif"
                            data-sub-images-input
                            class="block w-full text-xs text-neutral-600 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-neutral-300 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-neutral-700 hover:file:bg-neutral-50"
                        >
                        <p class="mt-1.5 text-[11px] text-neutral-500">Select multiple angles or detail shots (up to 10 files at once).</p>
                        @error('images')
                            <p class="mt-1 text-xs font-medium text-error-700">{{ $message }}</p>
                        @enderror
                        @error('images.*')
                            <p class="mt-1 text-xs font-medium text-error-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <div data-sub-images-preview class="mt-3 hidden grid-cols-4 gap-2 sm:grid-cols-5"></div>
                </div>
            </div>

            @if ($isEdit && $existingImages->isNotEmpty())
                <div class="mt-5 border-t border-neutral-200 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Saved gallery ({{ $existingImages->count() }})</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-6">
                        @foreach ($existingImages as $image)
                            <div class="group relative overflow-hidden rounded-lg border {{ $image->is_primary ? 'border-primary-600 ring-2 ring-primary-600/20' : 'border-neutral-200' }} bg-neutral-50">
                                <div class="aspect-[4/3] overflow-hidden bg-white">
                                    <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?? $product->name }}" class="h-full w-full object-cover">
                                </div>
                                @if ($image->is_primary)
                                    <span class="absolute left-1.5 top-1.5 rounded-full bg-primary-700 px-2 py-0.5 text-[10px] font-semibold text-white shadow-xs">Primary</span>
                                @endif
                                <div class="flex items-center justify-between gap-1 border-t border-neutral-200 bg-white px-2 py-1.5">
                                    @if (! $image->is_primary)
                                        <button
                                            form="primary-image-{{ $image->id }}"
                                            type="submit"
                                            class="text-[11px] font-semibold text-primary-700 transition hover:text-primary-800"
                                        >
                                            Set primary
                                        </button>
                                    @else
                                        <span class="text-[11px] font-medium text-neutral-400">Main</span>
                                    @endif
                                    <button
                                        form="delete-image-{{ $image->id }}"
                                        type="submit"
                                        onclick="return confirm('Remove this image?')"
                                        class="inline-flex size-6 items-center justify-center rounded text-neutral-400 transition hover:bg-error-50 hover:text-error-700"
                                        aria-label="Remove image"
                                    >
                                        <x-icon name="trash" class="size-3.5" />
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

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

        @foreach ($existingImages as $image)
            <form id="primary-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                @csrf
                @method('PATCH')
            </form>
            <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}">
                @csrf
                @method('DELETE')
            </form>
        @endforeach

        <section class="mt-5 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
            <div class="border-b border-neutral-200 px-5 py-4">
                <h2 class="text-sm font-bold text-neutral-900">Variants & stock</h2>
                <p class="mt-0.5 text-xs text-neutral-500">Pick or enter the exact colour so the matching colour swatch shows on the product page.</p>
            </div>

            <datalist id="bitmart-color-names">
                @foreach ($colorPresets as $preset)
                    <option value="{{ $preset['name'] }}">
                @endforeach
            </datalist>

            @if ($product->variants->isNotEmpty())
                <div class="divide-y divide-neutral-100">
                    @foreach ($product->variants as $variant)
                        @php($resolvedHex = \App\Support\ColorPalette::resolveHex($variant->color, $variant->color_hex))
                        <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" data-variant-row class="grid gap-3 px-5 py-4 sm:grid-cols-[0.8fr_1.4fr_1.1fr_100px_90px_auto] sm:items-end">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">Size</label>
                                <input name="size" value="{{ old('size', $variant->size) }}" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 px-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-neutral-500">Colour & swatch</label>
                                <div class="mt-1 flex items-center gap-1.5">
                                    <input
                                        type="color"
                                        name="color_hex"
                                        value="{{ $resolvedHex }}"
                                        data-color-hex
                                        aria-label="Colour swatch"
                                        class="h-9 w-10 shrink-0 cursor-pointer rounded-md border border-neutral-300 bg-white p-0.5"
                                    >
                                    <input
                                        name="color"
                                        value="{{ old('color', $variant->color) }}"
                                        list="bitmart-color-names"
                                        data-color-name
                                        required
                                        class="h-9 min-w-0 flex-1 rounded-md border border-neutral-300 px-2.5 text-sm"
                                    >
                                </div>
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

            <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" data-variant-row class="border-t border-neutral-200 bg-neutral-50 px-5 py-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-[0.8fr_1.4fr_1.1fr_100px_90px_auto] sm:items-end">
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500">Size</label>
                        <input name="size" placeholder="M" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 bg-white px-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500">Colour & swatch</label>
                        <div class="mt-1 flex items-center gap-1.5">
                            <input
                                type="color"
                                name="color_hex"
                                value="#171717"
                                data-color-hex
                                aria-label="Colour swatch"
                                class="h-9 w-10 shrink-0 cursor-pointer rounded-md border border-neutral-300 bg-white p-0.5"
                            >
                            <input
                                name="color"
                                placeholder="Black"
                                list="bitmart-color-names"
                                data-color-name
                                required
                                class="h-9 min-w-0 flex-1 rounded-md border border-neutral-300 bg-white px-2.5 text-sm"
                            >
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500">SKU</label>
                        <input name="sku" placeholder="SKU-M-BLK" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 bg-white px-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500">Price override</label>
                        <input name="price_override" type="number" class="mt-1 h-9 w-full rounded-md border border-neutral-300 bg-white px-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-neutral-500">Stock</label>
                        <input name="stock" type="number" min="0" value="0" required class="mt-1 h-9 w-full rounded-md border border-neutral-300 bg-white px-2.5 text-sm">
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="hidden" name="is_active" value="1">
                        <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary-700 px-3 text-xs font-semibold text-white transition hover:bg-primary-800">
                            <x-icon name="plus" class="size-3.5" />
                            Add
                        </button>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                    <span class="mr-1 text-[11px] font-medium text-neutral-500">Quick pick:</span>
                    @foreach ($colorPresets as $preset)
                        <button
                            type="button"
                            data-color-preset
                            data-preset-name="{{ $preset['name'] }}"
                            data-preset-hex="{{ $preset['hex'] }}"
                            title="{{ $preset['name'] }}"
                            class="inline-flex items-center gap-1 rounded-full border border-neutral-200 bg-white px-2 py-0.5 text-[11px] font-medium text-neutral-700 transition hover:border-primary-400 hover:bg-primary-50"
                        >
                            <span class="size-2.5 rounded-full border border-neutral-300" style="background-color: {{ $preset['hex'] }}"></span>
                            {{ $preset['name'] }}
                        </button>
                    @endforeach
                </div>
            </form>
        </section>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const colorMap = @json($colorLookup);

            // Primary image live preview
            const primaryInput = document.querySelector('[data-primary-image-input]');
            const primaryImg = document.querySelector('[data-primary-preview-img]');
            const primaryIcon = document.querySelector('[data-primary-preview-icon]');
            const primaryLabel = document.querySelector('[data-primary-file-name]');

            primaryInput?.addEventListener('change', () => {
                const file = primaryInput.files?.[0];
                if (!file || !primaryImg) return;
                const url = URL.createObjectURL(file);
                primaryImg.src = url;
                primaryImg.classList.remove('hidden');
                primaryIcon?.classList.add('hidden');
                if (primaryLabel) primaryLabel.textContent = file.name;
            });

            // Sub-images live preview + removable queue
            const subInput = document.querySelector('[data-sub-images-input]');
            const subPreview = document.querySelector('[data-sub-images-preview]');
            let queuedFiles = [];

            const renderSubPreviews = () => {
                if (!subPreview || !subInput) return;
                subPreview.innerHTML = '';

                if (queuedFiles.length === 0) {
                    subPreview.classList.add('hidden');
                    subPreview.classList.remove('grid');
                    return;
                }

                subPreview.classList.remove('hidden');
                subPreview.classList.add('grid');

                queuedFiles.forEach((file, idx) => {
                    const card = document.createElement('div');
                    card.className = 'relative overflow-hidden rounded-md border border-neutral-200 bg-white';
                    const url = URL.createObjectURL(file);
                    card.innerHTML = `
                        <img src="${url}" alt="" class="aspect-[4/3] w-full object-cover">
                        <button type="button" data-remove-queued="${idx}" class="absolute right-1 top-1 inline-flex size-5 items-center justify-center rounded-full bg-neutral-900/75 text-[11px] font-bold text-white hover:bg-error-700" aria-label="Remove">×</button>
                    `;
                    card.querySelector('[data-remove-queued]')?.addEventListener('click', () => {
                        queuedFiles.splice(idx, 1);
                        const dt = new DataTransfer();
                        queuedFiles.forEach((f) => dt.items.add(f));
                        subInput.files = dt.files;
                        renderSubPreviews();
                    });
                    subPreview.appendChild(card);
                });
            };

            subInput?.addEventListener('change', () => {
                queuedFiles = Array.from(subInput.files || []);
                renderSubPreviews();
            });

            // Variant color <-> hex sync + quick-pick presets
            document.querySelectorAll('[data-variant-row]').forEach((row) => {
                const nameInput = row.querySelector('[data-color-name]');
                const hexInput = row.querySelector('[data-color-hex]');
                if (!nameInput || !hexInput) return;

                nameInput.addEventListener('input', () => {
                    const key = nameInput.value.trim().toLowerCase();
                    if (colorMap[key]) {
                        hexInput.value = colorMap[key];
                    }
                });

                row.querySelectorAll('[data-color-preset]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        nameInput.value = btn.dataset.presetName || '';
                        hexInput.value = btn.dataset.presetHex || '#171717';
                    });
                });
            });
        });
    </script>

</x-layouts.admin>
