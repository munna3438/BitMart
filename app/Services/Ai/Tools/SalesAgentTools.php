<?php

namespace App\Services\Ai\Tools;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Notifications\OrderNotifier;
use App\Services\Orders\OrderNumberGenerator;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

final class SalesAgentTools
{
    /**
     * @var Collection<int, Product>
     */
    private Collection $matchedProducts;

    public function __construct(
        private readonly InventoryService $inventory,
        private readonly PaymentService $payments,
        private readonly OrderNumberGenerator $numbers,
        private readonly OrderNotifier $notifier,
    ) {
        $this->matchedProducts = collect();
    }

    /**
     * Return declarations for Google Gemini API function calling.
     *
     * @return array<int, array<string, mixed>>
     */
    public function declarations(): array
    {
        return [
            [
                'name' => 'search_products',
                'description' => 'Search Bitmart database for matching products and return their id, name, price, variants (size/color), and stock.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'query' => [
                            'type' => 'STRING',
                            'description' => 'Product name, search query, category, or keyword (e.g. t-shirt, kurti, sneakers, backpack).',
                        ],
                        'max_price' => [
                            'type' => 'NUMBER',
                            'description' => 'Optional maximum price in BDT taka.',
                        ],
                    ],
                ],
            ],
            [
                'name' => 'calculate_delivery',
                'description' => 'Calculate and return the delivery charge based on the customer\'s district.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'district' => [
                            'type' => 'STRING',
                            'description' => 'Customer district in Bangladesh (e.g. Dhaka, Chattogram, Sylhet, Khulna, Rajshahi).',
                        ],
                    ],
                    'required' => ['district'],
                ],
            ],
            [
                'name' => 'create_order',
                'description' => 'Save the order to Bitmart database after explicit confirmation. Returns order_id for COD, or sslcommerz_payment_url for online payment.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'customer_name' => [
                            'type' => 'STRING',
                            'description' => 'Recipient\'s full name.',
                        ],
                        'phone' => [
                            'type' => 'STRING',
                            'description' => 'Valid 11-digit Bangladeshi mobile number starting with 013, 014, 015, 016, 017, 018, or 019.',
                        ],
                        'address' => [
                            'type' => 'STRING',
                            'description' => 'Full delivery address including house, road, area/thana, and district.',
                        ],
                        'items' => [
                            'type' => 'ARRAY',
                            'description' => 'Array of items to purchase.',
                            'items' => [
                                'type' => 'OBJECT',
                                'properties' => [
                                    'product_id' => [
                                        'type' => 'INTEGER',
                                        'description' => 'Product ID.',
                                    ],
                                    'product_name' => [
                                        'type' => 'STRING',
                                        'description' => 'Product name (if product_id is not known).',
                                    ],
                                    'variant_id' => [
                                        'type' => 'INTEGER',
                                        'description' => 'Optional specific variant ID.',
                                    ],
                                    'size' => [
                                        'type' => 'STRING',
                                        'description' => 'Selected size (e.g. M, L, XL, 42).',
                                    ],
                                    'color' => [
                                        'type' => 'STRING',
                                        'description' => 'Selected color (e.g. White, Navy, Black).',
                                    ],
                                    'quantity' => [
                                        'type' => 'INTEGER',
                                        'description' => 'Quantity to order (minimum 1).',
                                    ],
                                ],
                                'required' => ['quantity'],
                            ],
                        ],
                        'payment_method' => [
                            'type' => 'STRING',
                            'description' => 'Payment method: "cod" (Cash on Delivery) or "online" (SSLCommerz: bKash, Nagad, Cards).',
                        ],
                        'email' => [
                            'type' => 'STRING',
                            'description' => 'Optional customer email address.',
                        ],
                        'note' => [
                            'type' => 'STRING',
                            'description' => 'Optional delivery instructions or notes.',
                        ],
                    ],
                    'required' => ['customer_name', 'phone', 'address', 'items', 'payment_method'],
                ],
            ],
            [
                'name' => 'track_order',
                'description' => 'Look up live status, courier tracking, and payment details of an existing order using an order number (e.g. BM-2026-0001) or customer phone number.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'order_identifier' => [
                            'type' => 'STRING',
                            'description' => 'The order number (e.g. BM-2026-0001) or the 11-digit customer phone number.',
                        ],
                    ],
                    'required' => ['order_identifier'],
                ],
            ],
        ];
    }

    /**
     * Execute a tool by name with arguments.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function execute(string $name, array $args): array
    {
        return match ($name) {
            'search_products' => $this->searchProducts(
                $args['query'] ?? null,
                isset($args['max_price']) ? (float) $args['max_price'] : null,
            ),
            'calculate_delivery' => $this->calculateDelivery(
                (string) ($args['district'] ?? 'Dhaka'),
            ),
            'create_order' => $this->createOrder($args),
            'track_order' => $this->trackOrder(
                (string) ($args['order_identifier'] ?? $args['order_number'] ?? $args['phone'] ?? ''),
            ),
            default => ['error' => "Unknown function: {$name}"],
        };
    }

    /**
     * Search products in database.
     *
     * @return array<string, mixed>
     */
    public function searchProducts(?string $query = null, ?float $maxPrice = null): array
    {
        $builder = Product::active()->with(['variants' => fn ($q) => $q->where('is_active', true), 'images', 'category', 'brand']);

        if (filled($query)) {
            $term = trim($query);
            $builder->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('slug', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('category', function ($cq) use ($term) {
                        $cq->where('name', 'like', "%{$term}%");
                    })
                    ->orWhereHas('brand', function ($bq) use ($term) {
                        $bq->where('name', 'like', "%{$term}%");
                    });
            });
        }

        if ($maxPrice !== null && $maxPrice > 0) {
            $builder->where('price', '<=', (int) $maxPrice);
        }

        $products = $builder->orderByDesc('is_featured')->limit(6)->get();

        if ($products->isEmpty() && filled($query)) {
            // Broaden search if terms separated by spaces
            $words = array_filter(explode(' ', trim($query)));
            if (count($words) > 1) {
                $products = Product::active()
                    ->with(['variants' => fn ($q) => $q->where('is_active', true), 'images', 'category'])
                    ->where(function ($q) use ($words) {
                        foreach ($words as $w) {
                            $q->orWhere('name', 'like', "%{$w}%");
                        }
                    })
                    ->limit(6)
                    ->get();
            }
        }

        // Store matched products for presentation
        $this->matchedProducts = $this->matchedProducts->merge($products)->unique('id')->values();

        $formatted = $products->map(function (Product $product) {
            $variants = $product->variants->map(function (ProductVariant $variant) {
                return [
                    'id' => $variant->id,
                    'sku' => $variant->sku,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'price' => $variant->effective_price,
                    'stock' => $variant->stock,
                    'in_stock' => $variant->stock > 0,
                ];
            })->values()->all();

            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $product->price,
                'badge' => $product->badge,
                'category' => $product->category?->name,
                'stock' => $product->stock,
                'in_stock' => $product->stock > 0,
                'variants' => $variants,
            ];
        })->values()->all();

        return [
            'count' => count($formatted),
            'products' => $formatted,
        ];
    }

    /**
     * Calculate delivery charge based on district.
     *
     * @return array<string, mixed>
     */
    public function calculateDelivery(string $district): array
    {
        $cleanDistrict = trim($district);
        $isDhaka = strcasecmp($cleanDistrict, 'Dhaka') === 0;

        $charge = $isDhaka ? 60 : 120;
        $timeframe = $isDhaka ? '1–3 business days' : '2–5 business days';
        $threshold = (int) config('bitmart.free_delivery_threshold', 2000);

        return [
            'district' => $cleanDistrict,
            'delivery_charge' => $charge,
            'currency' => 'BDT',
            'estimated_delivery' => $timeframe,
            'free_delivery_threshold' => $threshold,
            'note' => $isDhaka
                ? "Delivery inside Dhaka is ৳{$charge} (Free for orders over ৳{$threshold})."
                : "Delivery outside Dhaka ({$cleanDistrict}) is ৳{$charge} (Free for orders over ৳{$threshold}).",
        ];
    }

    /**
     * Track an order status and timeline.
     *
     * @return array<string, mixed>
     */
    public function trackOrder(string $identifier): array
    {
        $term = trim($identifier);
        if ($term === '') {
            return [
                'found' => false,
                'message' => 'Please provide an order number (e.g. BM-2026-0001) or your 11-digit mobile number to track your order.',
            ];
        }

        $order = Order::with(['items', 'statusHistories', 'address'])
            ->where('number', $term)
            ->first();

        if (! $order) {
            $normalizedPhone = $this->normalizePhone($term);
            if ($normalizedPhone) {
                $order = Order::with(['items', 'statusHistories', 'address'])
                    ->where('customer_phone', $normalizedPhone)
                    ->latest('id')
                    ->first();
            }
        }

        if (! $order) {
            return [
                'found' => false,
                'message' => "No order found matching '{$term}'. Please verify your order number (e.g. BM-2026-0001) or the 11-digit phone number used during checkout.",
            ];
        }

        $items = $order->items->map(function ($item) {
            $variant = array_filter([$item->size, $item->color]);
            $variantStr = ! empty($variant) ? ' ('.implode(', ', $variant).')' : '';

            return "{$item->product_name}{$variantStr} x {$item->quantity}";
        })->values()->all();

        $history = $order->statusHistories->map(function ($h) {
            return [
                'status' => $h->status->value,
                'label' => $h->status->label(),
                'note' => $h->note,
                'date' => $h->created_at->format('M d, Y h:i A'),
            ];
        })->values()->all();

        return [
            'found' => true,
            'order_number' => $order->number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_status' => $order->payment_status->value,
            'payment_method' => $order->payment_method->label(),
            'total' => $order->total,
            'placed_at' => $order->placed_at?->format('M d, Y h:i A') ?? $order->created_at->format('M d, Y h:i A'),
            'shipping_district' => $order->address?->district ?? '',
            'shipping_address' => $order->address?->address_line ?? '',
            'carrier' => $order->carrier ?? 'Steadfast / Pathao Courier',
            'tracking_number' => $order->tracking_number,
            'items' => $items,
            'timeline' => $history,
        ];
    }

    /**
     * Create customer order in database.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createOrder(array $data): array
    {
        $customerName = trim((string) ($data['customer_name'] ?? ''));
        $rawPhone = (string) ($data['phone'] ?? '');
        $address = trim((string) ($data['address'] ?? ''));
        $items = $data['items'] ?? [];
        $rawPaymentMethod = strtolower(trim((string) ($data['payment_method'] ?? 'cod')));
        $email = filled($data['email'] ?? null) ? trim((string) $data['email']) : null;
        $note = filled($data['note'] ?? null) ? trim((string) $data['note']) : null;

        // 1. Validate required customer details
        if ($customerName === '') {
            return ['error' => 'Customer name is required before placing the order.'];
        }

        $phone = $this->normalizePhone($rawPhone);
        if ($phone === null) {
            return [
                'error' => "Invalid phone number '{$rawPhone}'. Bangladeshi mobile numbers must be 11 digits starting with 013, 014, 015, 016, 017, 018, or 019.",
            ];
        }

        if ($address === '') {
            return ['error' => 'Full delivery address is required before placing the order.'];
        }

        if (! is_array($items) || count($items) === 0) {
            return ['error' => 'Order must contain at least one item.'];
        }

        // Determine PaymentMethod
        $isOnline = in_array($rawPaymentMethod, ['online', 'sslcommerz', 'card', 'bkash', 'nagad'], true);
        $paymentMethod = $isOnline ? PaymentMethod::Sslcommerz : PaymentMethod::Cod;

        // Resolve District and Area from address
        $district = $this->resolveDistrict($address);
        $area = $this->resolveArea($address, $district);

        // 2. Resolve items & check stock
        $resolvedLines = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $product = null;

            if (! empty($item['product_id'])) {
                $product = Product::active()->with('variants')->find($item['product_id']);
            }

            if (! $product && ! empty($item['product_name'])) {
                $product = Product::active()->with('variants')
                    ->where('name', 'like', '%'.trim($item['product_name']).'%')
                    ->first();
            }

            if (! $product) {
                return ['error' => 'Could not find product matching item: '.json_encode($item)];
            }

            // Variant selection
            $variant = $this->resolveVariant($product, $item);

            if (! $variant) {
                return [
                    'error' => "No matching active variant found for '{$product->name}' (Requested Size: ".($item['size'] ?? 'N/A').', Color: '.($item['color'] ?? 'N/A').').',
                ];
            }

            if ($variant->stock < $quantity) {
                return [
                    'error' => "Sorry, '{$product->name}' (Size: {$variant->size}, Color: {$variant->color}) only has {$variant->stock} in stock (requested {$quantity}).",
                ];
            }

            $unitPrice = $variant->effective_price;
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;

            $resolvedLines[] = [
                'product' => $product,
                'variant' => $variant,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
            ];
        }

        // 3. Calculate delivery fee and total
        $isDhaka = strcasecmp($district, 'Dhaka') === 0;
        $freeThreshold = (int) config('bitmart.free_delivery_threshold', 2000);
        $deliveryCharge = ($subtotal >= $freeThreshold) ? 0 : ($isDhaka ? 60 : 120);
        $total = $subtotal + $deliveryCharge;

        // 4. Create Order inside Transaction
        $user = auth()->user();
        $guestToken = $user ? null : Str::random(48);
        $customerEmail = $email ?: ($user?->email ?? "{$phone}@guest.bitmart.test");

        $order = DB::transaction(function () use (
            $user,
            $guestToken,
            $paymentMethod,
            $subtotal,
            $deliveryCharge,
            $total,
            $customerName,
            $customerEmail,
            $phone,
            $note,
            $address,
            $area,
            $district,
            $resolvedLines,
        ): Order {
            $order = Order::create([
                'number' => 'TMP-'.Str::uuid(),
                'user_id' => $user?->id,
                'guest_token' => $guestToken,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => $paymentMethod,
                'delivery_method' => DeliveryMethod::Standard,
                'currency' => 'BDT',
                'subtotal' => $subtotal,
                'discount' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'delivery_charge' => $deliveryCharge,
                'total' => $total,
                'customer_name' => $customerName,
                'customer_email' => $customerEmail,
                'customer_phone' => $phone,
                'note' => $note ?: 'Placed via BitMart AI Sales Assistant',
                'placed_at' => now(),
            ]);

            $orderNumber = $this->numbers->generate($order->id);
            $order->update(['number' => $orderNumber]);

            // Create OrderItems
            foreach ($resolvedLines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_variant_id' => $line['variant']->id,
                    'product_name' => $line['product']->name,
                    'product_slug' => $line['product']->slug,
                    'sku' => $line['variant']->sku,
                    'size' => $line['variant']->size,
                    'color' => $line['variant']->color,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                    'icon' => $line['product']->icon,
                    'tint' => $line['product']->tint,
                    'image' => $line['product']->image,
                ]);
            }

            // Create OrderAddress
            $order->addresses()->create([
                'type' => 'shipping',
                'name' => $customerName,
                'phone' => $phone,
                'address_line' => $address,
                'area' => $area,
                'district' => $district,
                'postal_code' => null,
            ]);

            // Status history
            $order->statusHistories()->create([
                'status' => OrderStatus::Pending,
                'note' => 'Order placed via BitMart AI Sales Assistant.',
                'user_id' => $user?->id,
            ]);

            // Commit inventory sale
            $inventoryLines = collect($resolvedLines)->map(fn ($l) => [
                'variantId' => $l['variant']->id,
                'quantity' => $l['quantity'],
                'productId' => $l['product']->id,
            ])->values()->all();

            $this->inventory->commitSale($order, $inventoryLines, $user);

            $this->payments->createForOrder($order, $paymentMethod);

            // Save to session so user can view / track their order
            session()->put('last_order_number', $order->number);
            if ($order->guest_token !== null) {
                session()->put('orders.'.$order->number, $order->guest_token);
            }

            // Dispatch notification
            DB::afterCommit(function () use ($order) {
                try {
                    $this->notifier->orderPlaced($order);
                } catch (\Throwable $e) {
                    Log::warning('Order notification failed: '.$e->getMessage());
                }
            });

            return $order;
        });

        // Handle payment return outside the transaction so payment initiation failures
        // don't crash the endpoint or lose the saved order record.
        if ($paymentMethod === PaymentMethod::Cod) {
            return [
                'success' => true,
                'order_id' => $order->number,
                'payment_method' => 'cod',
                'subtotal' => $subtotal,
                'delivery_charge' => $deliveryCharge,
                'total' => $total,
                'currency' => 'BDT',
                'estimated_delivery' => $isDhaka ? '1–3 business days' : '2–5 business days',
                'message' => "Order #{$order->number} placed successfully with Cash on Delivery.",
            ];
        }

        try {
            $paymentUrl = $this->payments->startOnlinePayment($order);
        } catch (RuntimeException $exception) {
            $payment = $order->payments()->latest()->first();

            if ($payment) {
                $this->payments->markFailed($payment);
            }

            return [
                'success' => false,
                'order_number' => $order->number,
                'payment_method' => 'online',
                'retry_url' => route('order.failed', $order->number),
                'error' => $exception->getMessage(),
            ];
        }

        return [
            'success' => true,
            'order_id' => $order->number,
            'payment_method' => 'online',
            'subtotal' => $subtotal,
            'delivery_charge' => $deliveryCharge,
            'total' => $total,
            'currency' => 'BDT',
            'sslcommerz_payment_url' => $paymentUrl,
            'message' => "Order #{$order->number} created. Customer must be redirected to SSLCommerz to complete payment.",
        ];
    }

    /**
     * @return Collection<int, Product>
     */
    public function getMatchedProducts(): Collection
    {
        return $this->matchedProducts;
    }

    /**
     * Normalize Bangladeshi mobile numbers (e.g. +88017... -> 017...).
     */
    public function normalizePhone(string $input): ?string
    {
        $digits = preg_replace('/\D/', '', $input);

        if (str_starts_with($digits, '8801')) {
            $digits = substr($digits, 2);
        }

        if (preg_match('/^01[3-9]\d{8}$/', $digits)) {
            return $digits;
        }

        return null;
    }

    /**
     * Resolve district from address text or Bitmart config list.
     */
    private function resolveDistrict(string $address): string
    {
        $districts = config('bitmart.districts', [
            'Dhaka', 'Chattogram', 'Khulna', 'Rajshahi', 'Sylhet', 'Barishal', 'Rangpur', 'Mymensingh', 'Cumilla', 'Narayanganj',
        ]);

        foreach ($districts as $d) {
            if (stripos($address, $d) !== false) {
                return $d;
            }
        }

        return 'Dhaka';
    }

    private function resolveArea(string $address, string $district): string
    {
        $parts = array_values(array_filter(
            array_map('trim', explode(',', $address)),
            fn (string $part): bool => $part !== '',
        ));

        if (count($parts) > 1) {
            return $parts[count($parts) - 2];
        }

        return $district;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function resolveVariant(Product $product, array $item): ?ProductVariant
    {
        $activeVariants = $product->variants->where('is_active', true);

        if (! empty($item['variant_id'])) {
            return $activeVariants->firstWhere('id', (int) $item['variant_id']);
        }

        $size = filled($item['size'] ?? null) ? trim((string) $item['size']) : null;
        $color = filled($item['color'] ?? null) ? trim((string) $item['color']) : null;

        if ($size !== null && $color !== null) {
            $match = $activeVariants->first(function ($v) use ($size, $color) {
                return strcasecmp((string) $v->size, $size) === 0
                    && strcasecmp((string) $v->color, $color) === 0;
            });
            if ($match) {
                return $match;
            }
        }

        if ($size !== null) {
            $match = $activeVariants->first(function ($v) use ($size) {
                return strcasecmp((string) $v->size, $size) === 0 && $v->stock > 0;
            }) ?: $activeVariants->first(fn ($v) => strcasecmp((string) $v->size, $size) === 0);

            if ($match) {
                return $match;
            }
        }

        if ($color !== null) {
            $match = $activeVariants->first(function ($v) use ($color) {
                return strcasecmp((string) $v->color, $color) === 0 && $v->stock > 0;
            }) ?: $activeVariants->first(fn ($v) => strcasecmp((string) $v->color, $color) === 0);

            if ($match) {
                return $match;
            }
        }

        // Default to first variant in stock, or first variant
        return $activeVariants->firstWhere('stock', '>', 0) ?? $activeVariants->first();
    }
}
