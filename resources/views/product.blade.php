<x-layouts.app :title="$product['name'] . ' — BitMart'" :description="$product['short']">

    <script>
        window.__BITMART_ACTIVE_PRODUCT = {
            id: {{ $product['id'] }},
            name: @json($product['name']),
            slug: @json($product['slug']),
            price: {{ $product['price'] }},
            stock: {{ $product['stock'] }},
            icon: @json($product['icon'] ?? 'shopping-bag'),
            image: @json($product['image'] ?? null),
            sizes: @json($product['sizes'] ?? []),
            colors: @json($product['colors'] ?? [])
        };
    </script>

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => '/'],
            ['label' => $product['category'], 'href' => '#'],
            ['label' => $product['name']],
        ]" />

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_400px] lg:gap-12 xl:grid-cols-[minmax(0,1fr)_440px]">

            {{-- Gallery --}}
            @php
                $galleryImages = $product['images'] ?? [];
                if ($galleryImages === [] && ! empty($product['image'])) {
                    $galleryImages = [[
                        'id' => 0,
                        'url' => asset($product['image']),
                        'path' => $product['image'],
                        'alt' => $product['name'],
                        'isPrimary' => true,
                    ]];
                }
            @endphp
            <div class="lg:col-start-1 lg:row-start-1" data-pdp-gallery data-gallery-images='@json($galleryImages)'>
                <div class="relative overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
                    <div
                        data-pdp-stage
                        class="relative flex aspect-[4/3] items-center justify-center overflow-hidden {{ $galleryImages !== [] ? 'bg-neutral-50' : 'bg-primary-50 text-primary-700' }}"
                    >
                        @if ($galleryImages !== [])
                            <img
                                src="{{ $galleryImages[0]['url'] }}"
                                alt="{{ $galleryImages[0]['alt'] }}"
                                data-pdp-main-img
                                class="h-full w-full cursor-zoom-in object-contain transition-transform duration-200 ease-out"
                            >
                        @else
                            <x-icon :name="$product['icon']" class="size-32 opacity-80" />
                        @endif

                        @if ($product['badge'])
                            <span class="pointer-events-none absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-neutral-800 shadow-sm">
                                <x-icon name="star" filled class="size-3.5 text-warning-500" />
                                {{ $product['badge'] }}
                            </span>
                        @endif

                        @php $wishlisted = in_array($product['slug'], $layoutWishlistIds ?? [], true); @endphp
                        <button
                            type="button"
                            data-wishlist
                            data-wishlist-product="{{ $product['slug'] }}"
                            @if ($wishlisted) data-wishlisted="true" @endif
                            @class([
                                'absolute right-4 top-4 z-10 inline-flex size-10 items-center justify-center rounded-full shadow-xs backdrop-blur transition hover:text-error-600',
                                'bg-white/90 text-neutral-500' => ! $wishlisted,
                                'bg-white text-error-600' => $wishlisted,
                            ])
                            aria-label="{{ $wishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                        >
                            <x-icon name="heart" filled class="size-5" />
                        </button>

                        @if ($galleryImages !== [])
                            @if (count($galleryImages) > 1)
                                <button
                                    type="button"
                                    data-pdp-prev
                                    aria-label="Previous image"
                                    class="absolute left-3 top-1/2 z-10 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full border border-neutral-200 bg-white/90 text-neutral-700 shadow-xs transition hover:bg-white"
                                >
                                    <x-icon name="chevron-left" class="size-4.5" />
                                </button>
                                <button
                                    type="button"
                                    data-pdp-next
                                    aria-label="Next image"
                                    class="absolute right-3 top-1/2 z-10 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full border border-neutral-200 bg-white/90 text-neutral-700 shadow-xs transition hover:bg-white"
                                >
                                    <x-icon name="chevron-right" class="size-4.5" />
                                </button>
                                <span data-pdp-counter class="pointer-events-none absolute bottom-3 left-3 rounded-full bg-neutral-900/70 px-2.5 py-1 text-[11px] font-semibold tabular-nums text-white backdrop-blur-xs">
                                    1 / {{ count($galleryImages) }}
                                </span>
                            @endif

                            <button
                                type="button"
                                data-pdp-zoom-btn
                                aria-label="Zoom image"
                                class="absolute bottom-3 right-3 z-10 inline-flex h-8 items-center gap-1.5 rounded-full border border-neutral-200 bg-white/90 px-3 text-xs font-semibold text-neutral-700 shadow-xs backdrop-blur-xs transition hover:bg-white hover:text-primary-700"
                            >
                                <x-icon name="zoom-in" class="size-3.5" />
                                <span>Zoom</span>
                            </button>
                        @endif
                    </div>
                </div>

                @if (count($galleryImages) > 1)
                    <div class="mt-3 grid grid-cols-4 gap-2.5 sm:grid-cols-5" data-pdp-thumbs>
                        @foreach ($galleryImages as $index => $img)
                            <button
                                type="button"
                                data-pdp-thumb="{{ $index }}"
                                @if ($index === 0) data-active="true" @endif
                                class="group overflow-hidden rounded-lg border border-neutral-200 bg-neutral-50 transition hover:border-neutral-400 data-[active=true]:border-primary-700 data-[active=true]:ring-2 data-[active=true]:ring-primary-700/20"
                                aria-label="View product image {{ $index + 1 }}"
                            >
                                <div class="aspect-[4/3] overflow-hidden bg-white">
                                    <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}" class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-105" loading="lazy">
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Lightbox zoom modal --}}
            @if ($galleryImages !== [])
                <div data-pdp-lightbox class="fixed inset-0 z-[70] hidden flex-col bg-neutral-950/92 text-white backdrop-blur-xs" role="dialog" aria-modal="true" aria-label="Product image zoom">
                    <div class="flex items-center justify-between gap-4 border-b border-white/10 px-4 py-3 sm:px-6">
                        <div class="flex items-center gap-3 min-w-0">
                            <span data-lb-counter class="shrink-0 rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-semibold tabular-nums">1 / {{ count($galleryImages) }}</span>
                            <p class="truncate text-sm font-medium text-neutral-200">{{ $product['name'] }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" data-lb-zoom class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-3 text-xs font-semibold text-white transition hover:bg-white/20" aria-label="Toggle zoom">
                                <x-icon name="zoom-in" class="size-4" data-lb-zoom-in-icon />
                                <x-icon name="zoom-out" class="hidden size-4" data-lb-zoom-out-icon />
                                <span data-lb-zoom-label>Zoom in</span>
                            </button>
                            <button type="button" data-lb-close class="inline-flex size-9 items-center justify-center rounded-lg border border-white/15 bg-white/10 text-white transition hover:bg-white/20" aria-label="Close zoom view">
                                <x-icon name="x" class="size-5" />
                            </button>
                        </div>
                    </div>

                    <div class="relative flex flex-1 items-center justify-center overflow-hidden p-4 sm:p-8" data-lb-stage>
                        @if (count($galleryImages) > 1)
                            <button type="button" data-lb-prev class="absolute left-3 top-1/2 z-20 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/15 bg-neutral-900/70 text-white transition hover:bg-neutral-800 sm:left-5" aria-label="Previous image">
                                <x-icon name="chevron-left" class="size-5" />
                            </button>
                            <button type="button" data-lb-next class="absolute right-3 top-1/2 z-20 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/15 bg-neutral-900/70 text-white transition hover:bg-neutral-800 sm:right-5" aria-label="Next image">
                                <x-icon name="chevron-right" class="size-5" />
                            </button>
                        @endif

                        <img
                            src="{{ $galleryImages[0]['url'] }}"
                            alt="{{ $galleryImages[0]['alt'] }}"
                            data-lb-img
                            class="max-h-full max-w-full cursor-zoom-in select-none rounded-lg object-contain transition-transform duration-200 ease-out"
                        >
                    </div>

                    @if (count($galleryImages) > 1)
                        <div class="border-t border-white/10 px-4 py-3">
                            <div class="mx-auto flex max-w-xl items-center justify-center gap-2 overflow-x-auto" data-lb-thumbs>
                                @foreach ($galleryImages as $index => $img)
                                    <button
                                        type="button"
                                        data-lb-thumb="{{ $index }}"
                                        @if ($index === 0) data-active="true" @endif
                                        class="h-12 w-16 shrink-0 overflow-hidden rounded-md border-2 border-transparent opacity-60 transition hover:opacity-100 data-[active=true]:border-primary-500 data-[active=true]:opacity-100"
                                        aria-label="Select image {{ $index + 1 }}"
                                    >
                                        <img src="{{ $img['url'] }}" alt="{{ $img['alt'] }}" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Buy box --}}
            <div class="lg:col-start-2 lg:row-start-1 lg:row-span-2">
                <div class="space-y-4 lg:sticky lg:top-24">

                    <div class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-semibold uppercase tracking-wide text-neutral-500">{{ $product['brand'] }}</span>
                            @if ($product['badge'])
                                <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-[11px] font-semibold text-primary-800">
                                    <x-icon name="check" class="size-3" />{{ $product['badge'] }}
                                </span>
                            @endif
                        </div>

                        <h1 class="mt-2 text-xl font-semibold leading-snug tracking-tight text-neutral-900 sm:text-2xl">{{ $product['name'] }}</h1>

                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm text-neutral-500">
                            <span class="inline-flex items-center gap-1">
                                <x-icon name="star" filled class="size-4 text-warning-500" />
                                <span class="font-semibold text-neutral-700">{{ $product['rating'] }}</span>
                            </span>
                            <span>({{ number_format($product['reviews']) }} reviews)</span>
                            <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-semibold text-primary-800">
                                <x-icon name="shield-check" class="size-3" />Verified reviews
                            </span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-baseline gap-2">
                            <span class="text-2xl font-bold tracking-tight text-neutral-900">৳{{ number_format($product['price']) }}</span>
                            @if ($product['originalPrice'])
                                <span class="text-sm text-neutral-400 line-through">৳{{ number_format($product['originalPrice']) }}</span>
                                @if ($discount)
                                    <span class="rounded-md bg-error-50 px-1.5 py-0.5 text-xs font-bold text-error-700">-{{ $discount }}%</span>
                                @endif
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-neutral-500">Price includes all taxes</p>

                        <div class="mt-4 flex items-center gap-2 text-sm font-medium text-warning-700">
                            <x-icon name="zap" class="size-4" />
                            Only {{ $product['stock'] }} left in stock
                        </div>

                        {{-- Colours --}}
                        <div class="mt-6">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-neutral-900">Colour: <span data-color-label class="font-medium text-neutral-600">{{ $product['defaultColor'] ?? $product['colors'][0] }}</span></p>
                            </div>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                @foreach ($product['colorSwatches'] as $swatch)
                                    <button
                                        type="button"
                                        data-color-option="{{ $swatch['name'] }}"
                                        @if (($product['defaultColor'] ?? $product['colors'][0]) === $swatch['name']) data-selected="true" @endif
                                        class="inline-flex h-10 items-center gap-2 rounded-md border border-neutral-300 px-3.5 text-sm font-medium text-neutral-700 transition hover:border-neutral-400 data-[selected=true]:border-primary-600 data-[selected=true]:bg-primary-50 data-[selected=true]:text-primary-800"
                                    >
                                        <span class="size-3.5 shrink-0 rounded-full border border-neutral-300 shadow-2xs" style="background-color: {{ $swatch['hex'] }}"></span>
                                        {{ $swatch['name'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Sizes --}}
                        <div class="mt-6">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-neutral-900">Size: <span data-size-label class="font-medium text-neutral-600">{{ $product['defaultSize'] ?? $product['sizes'][0] }}</span></p>
                                <button type="button" class="text-xs font-semibold text-primary-700 transition hover:text-primary-800 hover:underline">Size guide</button>
                            </div>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                @foreach ($product['sizes'] as $size)
                                    <button
                                        type="button"
                                        data-size-option="{{ $size }}"
                                        @if (($product['defaultSize'] ?? $product['sizes'][0]) === $size) data-selected="true" @endif
                                        class="inline-flex h-10 min-w-12 items-center justify-center rounded-md border border-neutral-300 px-3.5 text-sm font-medium text-neutral-700 transition hover:border-neutral-400 data-[selected=true]:border-primary-600 data-[selected=true]:bg-primary-50 data-[selected=true]:text-primary-800"
                                    >
                                        {{ $size }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Quantity --}}
                        <div class="mt-6">
                            <p class="text-sm font-semibold text-neutral-900">Quantity</p>
                            <div class="mt-2.5 inline-flex items-center rounded-md border border-neutral-300">
                                <button type="button" data-qty-minus class="inline-flex size-11 items-center justify-center rounded-l-md text-neutral-600 transition hover:bg-neutral-100" aria-label="Decrease quantity">
                                    <x-icon name="minus" class="size-4" />
                                </button>
                                <input
                                    type="number"
                                    data-qty-input
                                    value="1"
                                    min="1"
                                    max="10"
                                    inputmode="numeric"
                                    aria-label="Quantity"
                                    class="h-11 w-14 border-x border-neutral-300 bg-white text-center text-sm font-semibold tabular-nums text-neutral-900 focus:outline-none"
                                >
                                <button type="button" data-qty-plus class="inline-flex size-11 items-center justify-center rounded-r-md text-neutral-600 transition hover:bg-neutral-100" aria-label="Increase quantity">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="mt-6 flex gap-2.5">
                            <button
                                type="button"
                                data-add-to-cart
                                data-pdp-add
                                data-product="{{ $product['slug'] }}"
                                class="inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]"
                            >
                                <x-icon name="cart" class="size-4.5" />
                                Add to Cart
                            </button>
                            <a
                                href="{{ route('checkout.index') }}"
                                data-pdp-buy
                                class="inline-flex h-12 items-center justify-center gap-2 rounded-lg border border-neutral-300 bg-white px-5 text-sm font-semibold text-neutral-800 transition hover:bg-neutral-50"
                            >
                                Buy Now
                            </a>
                            <button
                                type="button"
                                data-wishlist
                                data-wishlist-product="{{ $product['slug'] }}"
                                @if ($wishlisted) data-wishlisted="true" @endif
                                @class([
                                    'inline-flex size-12 items-center justify-center rounded-lg border bg-white transition hover:border-error-600 hover:text-error-600',
                                    'border-neutral-300 text-neutral-600' => ! $wishlisted,
                                    'border-error-600 text-error-600' => $wishlisted,
                                ])
                                aria-label="{{ $wishlisted ? 'Remove from wishlist' : 'Add to wishlist' }}"
                            >
                                <x-icon name="heart" class="size-5" />
                            </button>
                        </div>

                        <ul class="mt-6 space-y-2.5 border-t border-neutral-200 pt-5 text-sm text-neutral-600">
                            <li class="flex items-start gap-2.5">
                                <x-icon name="truck" class="mt-0.5 size-4.5 shrink-0 text-primary-700" />
                                <span>{{ $product['delivery'] }} · Free delivery over ৳2,000</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <x-icon name="rotate-ccw" class="mt-0.5 size-4.5 shrink-0 text-primary-700" />
                                <span>7-day easy return on eligible items</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <x-icon name="banknote" class="mt-0.5 size-4.5 shrink-0 text-primary-700" />
                                <span>Cash on Delivery available</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <x-icon name="shield-check" class="mt-0.5 size-4.5 shrink-0 text-primary-700" />
                                <span>Secure payment — bKash, Nagad or card</span>
                            </li>
                        </ul>

                        <p class="mt-4 font-bengali text-[15px] leading-[1.65] text-neutral-500">ঢাকায় ডেলিভারি ১–৩ দিন · সারা বাংলাদেশে ২–৫ দিন</p>
                    </div>

                    {{-- AI nudge --}}
                    <div class="rounded-xl border border-ai-200 bg-ai-50 p-4">
                        <div class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-ai-600">
                                <x-icon name="sparkles" class="size-4.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-ai-700">Need help choosing?</p>
                                <p class="mt-1 text-xs leading-relaxed text-ai-800">Ask BitMart AI about fit, fabric and the right size for you.</p>
                                <button type="button" data-ai-trigger data-ai-product="{{ $product['slug'] }}" class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-lg bg-ai-600 px-4 text-xs font-semibold text-white transition hover:bg-ai-700">
                                    <x-icon name="sparkles" class="size-3.5" />
                                    Ask BitMart AI
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Trust grid --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach([
                            ['shield-check', 'Secure payment', 'Protected checkout'],
                            ['rotate-ccw', 'Easy returns', '7-day return window'],
                            ['truck', 'Fast delivery', 'Across Bangladesh'],
                            ['headphones', 'Support', '24/7 customer care'],
                        ] as [$icon, $title, $sub])
                            <div class="rounded-xl border border-neutral-200 bg-white p-3.5">
                                <x-icon :name="$icon" class="size-5 text-primary-700" />
                                <p class="mt-2 text-xs font-bold text-neutral-900">{{ $title }}</p>
                                <p class="mt-0.5 text-[11px] text-neutral-500">{{ $sub }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="lg:col-start-1 lg:row-start-2">
                <div data-tabs>
                    <div class="border-b border-neutral-200">
                        <nav class="flex gap-6 overflow-x-auto no-scrollbar" role="tablist" aria-label="Product information">
                            @foreach(['description' => 'Description', 'specifications' => 'Specifications', 'delivery' => 'Delivery & Returns'] as $key => $label)
                                <button
                                    type="button"
                                    role="tab"
                                    data-tab="{{ $key }}"
                                    @if ($loop->first) data-selected="true" aria-selected="true" @endif
                                    class="shrink-0 border-b-2 border-transparent pb-3 text-sm font-semibold text-neutral-500 transition hover:text-neutral-800 data-[selected=true]:border-primary-700 data-[selected=true]:text-neutral-900"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </nav>
                    </div>

                    <div data-tab-panel="description" class="py-6">
                        <p class="max-w-3xl text-sm leading-relaxed text-neutral-600">{{ $product['description'] }}</p>

                        <h3 class="mt-6 text-sm font-bold text-neutral-900">Highlights</h3>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            @foreach ($product['highlights'] as $highlight)
                                <li class="flex items-start gap-2.5 text-sm text-neutral-600">
                                    <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-primary-700" />
                                    {{ $highlight }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div data-tab-panel="specifications" class="hidden py-6">
                        <dl class="max-w-2xl divide-y divide-neutral-100 overflow-hidden rounded-xl border border-neutral-200">
                            @foreach ($product['specs'] as [$label, $value])
                                <div class="flex items-center justify-between gap-4 bg-white px-4 py-3 text-sm">
                                    <dt class="text-neutral-500">{{ $label }}</dt>
                                    <dd class="text-right font-medium text-neutral-900">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <div data-tab-panel="delivery" class="hidden py-6">
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach([
                                ['truck', 'Delivery', 'Standard delivery in ' . $product['deliveryDays'] . '. Free over ৳2,000, otherwise ৳60.'],
                                ['rotate-ccw', 'Returns', '7-day easy return on eligible items. Items must be unworn with tags attached.'],
                                ['banknote', 'Cash on Delivery', 'Pay in cash when your order arrives, where COD is available.'],
                                ['shield-check', 'Secure payment', 'Payment details are never stored on BitMart servers.'],
                            ] as [$icon, $title, $body])
                                <div class="rounded-xl border border-neutral-200 bg-white p-4">
                                    <span class="flex size-9 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                                        <x-icon :name="$icon" class="size-4.5" />
                                    </span>
                                    <p class="mt-3 text-sm font-bold text-neutral-900">{{ $title }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">{{ $body }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Reviews --}}
                <div class="border-t border-neutral-200 pt-8">
                    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight text-neutral-900 sm:text-2xl">Ratings &amp; reviews</h2>
                            <p class="mt-1.5 text-sm text-neutral-500">Only customers who bought this item can review it.</p>
                        </div>

                        @if ($product['canReview'])
                            <a href="#write-review" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
                                <x-icon name="pencil" class="size-4" />
                                Write a review
                            </a>
                        @elseif ($product['existingReview'])
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-3 py-1.5 text-xs font-semibold text-warning-700">
                                <x-icon name="clock" class="size-3.5" />
                                Your review is {{ strtolower($product['existingReview']['status']) }}
                            </span>
                        @elseif (! auth()->check())
                            <a href="{{ route('login') }}" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-4 text-sm font-semibold text-neutral-800 transition hover:bg-neutral-50">
                                <x-icon name="user" class="size-4" />
                                Sign in to review
                            </a>
                        @endif
                    </div>

                    <div class="grid gap-4 md:grid-cols-[240px_minmax(0,1fr)]">
                        <div class="rounded-xl border border-neutral-200 bg-white p-5 text-center">
                            <p class="text-4xl font-extrabold tracking-tight text-neutral-900">{{ $product['reviews'] ? number_format($product['rating'], 1) : '—' }}</p>
                            <div class="mt-2 flex items-center justify-center gap-0.5">
                                @for ($i = 0; $i < 5; $i++)
                                    <x-icon name="star" filled class="size-4 {{ $i < round($product['rating']) ? 'text-warning-500' : 'text-neutral-200' }}" />
                                @endfor
                            </div>
                            <p class="mt-1.5 text-xs text-neutral-500">
                                {{ $product['reviews'] ? number_format($product['reviews']).' '.\Illuminate\Support\Str::plural('review', $product['reviews']) : 'No reviews yet' }}
                            </p>
                            @if ($product['reviews'])
                                <span class="mt-3 inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-1 text-[11px] font-semibold text-primary-800">
                                    <x-icon name="shield-check" class="size-3" />Verified reviews
                                </span>
                            @endif
                        </div>

                        <div class="space-y-2">
                            @foreach ([5, 4, 3, 2, 1] as $star)
                                <div class="flex items-center gap-3">
                                    <span class="w-3 text-xs text-neutral-600">{{ $star }}</span>
                                    <x-icon name="star" filled class="size-3.5 text-warning-500" />
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-neutral-100">
                                        <div class="h-full rounded-full bg-warning-500" style="width: {{ $product['ratingBreakdown'][$star] }}%"></div>
                                    </div>
                                    <span class="w-9 text-right text-xs tabular-nums text-neutral-500">{{ $product['ratingBreakdown'][$star] }}%</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($product['canReview'])
                        <div id="write-review" class="mt-5 rounded-xl border border-primary-200 bg-primary-50/60 p-4 sm:p-5">
                            <h3 class="text-base font-bold text-neutral-900">Write a review</h3>
                            <p class="mt-1 text-sm text-neutral-600">Share your experience with other shoppers. Reviews are published after moderation.</p>

                            <form method="POST" action="{{ route('products.reviews.store', $product['slug']) }}" class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <label for="rating" class="block text-sm font-semibold text-neutral-900">Rating <span class="text-error-700" aria-hidden="true">*</span></label>
                                    <select id="rating" name="rating" required class="mt-2 h-11 w-full rounded-md border border-neutral-300 bg-white px-3.5 text-sm text-neutral-800 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30">
                                        @foreach ([5, 4, 3, 2, 1] as $star)
                                            <option value="{{ $star }}" @selected(old('rating') == $star)>{{ $star }} {{ \Illuminate\Support\Str::plural('star', $star) }}</option>
                                        @endforeach
                                    </select>
                                    @error('rating')
                                        <p class="mt-1.5 text-xs font-medium text-error-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <x-form-field label="Review title" name="title" placeholder="Sums up your experience" required />

                                <div>
                                    <label for="body" class="block text-sm font-semibold text-neutral-900">Your review <span class="text-error-700" aria-hidden="true">*</span></label>
                                    <textarea id="body" name="body" rows="4" required placeholder="What did you like or dislike? How was the fit and quality?" class="mt-2 w-full rounded-md border border-neutral-300 bg-white px-3.5 py-3 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-600/30">{{ old('body') }}</textarea>
                                    @error('body')
                                        <p class="mt-1.5 text-xs font-medium text-error-700" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
                                    <x-icon name="send" class="size-4" />
                                    Submit review
                                </button>
                            </form>
                        </div>
                    @endif

                    <div class="mt-5 space-y-3">
                        @forelse ($product['reviewsList'] as $review)
                            <article class="rounded-xl border border-neutral-200 bg-white p-4 sm:p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-9 items-center justify-center rounded-full bg-primary-100 text-xs font-bold text-primary-800">
                                            {{ strtoupper(substr($review['name'], 0, 1)) }}
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-neutral-900">{{ $review['name'] }}</p>
                                            <div class="mt-0.5 flex items-center gap-1.5">
                                                <span class="inline-flex items-center gap-0.5">
                                                    @for ($i = 0; $i < 5; $i++)
                                                        <x-icon name="star" filled class="size-3 {{ $i < $review['rating'] ? 'text-warning-500' : 'text-neutral-200' }}" />
                                                    @endfor
                                                </span>
                                                <span class="text-xs text-neutral-500">{{ $review['date'] }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    @if ($review['verified'])
                                        <span class="hidden shrink-0 items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-semibold text-success-700 sm:inline-flex">
                                            <x-icon name="check" class="size-3" />Verified purchase
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-3 text-sm font-bold text-neutral-900">{{ $review['title'] }}</p>
                                <p class="mt-1 text-sm leading-relaxed text-neutral-600">{{ $review['body'] }}</p>
                            </article>
                        @empty
                            <div class="rounded-xl border border-dashed border-neutral-300 bg-white p-8 text-center">
                                <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-500">
                                    <x-icon name="star" class="size-6" />
                                </span>
                                <p class="mt-3 text-sm font-semibold text-neutral-900">No reviews yet</p>
                                <p class="mt-1 text-sm text-neutral-500">Reviews from verified buyers will appear here after moderation.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Related --}}
    <section class="border-t border-neutral-200 bg-neutral-50">
        <div class="mx-auto w-full max-w-[1320px] px-4 py-12 md:px-6 md:py-16 lg:px-8">
            <div class="mb-8 flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-neutral-900 sm:text-3xl">You may also like</h2>
                    <p class="mt-1.5 text-sm text-neutral-500">Similar products shoppers picked</p>
                </div>
                <a href="{{ route('cart.index') }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary-700 transition hover:text-primary-800">
                    View cart
                    <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                @foreach ($related as $relatedProduct)
                    <x-product-card
                        :href="route('products.show', $relatedProduct['slug'])"
                        :name="$relatedProduct['name']"
                        :slug="$relatedProduct['slug']"
                        :price="$relatedProduct['price']"
                        :original-price="$relatedProduct['originalPrice']"
                        :rating="$relatedProduct['rating']"
                        :reviews="$relatedProduct['reviews']"
                        :icon="$relatedProduct['icon']"
                        :tint="$relatedProduct['tint']"
                    />
                @endforeach
            </div>
        </div>
    </section>

</x-layouts.app>
