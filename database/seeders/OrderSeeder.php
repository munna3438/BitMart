<?php

namespace Database\Seeders;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::all()->keyBy('code');
        $mainBranch = $branches->get('MAIN-DHK') ?? Branch::first();
        $ctgBranch = $branches->get('CTG-01');
        $sylBranch = $branches->get('SYL-01');

        $products = Product::with('variants')->get()->keyBy('slug');
        if ($products->isEmpty()) {
            return;
        }

        // 1. Create realistic registered customers
        $customersData = [
            [
                'name' => 'Tanvir Ahmed',
                'email' => 'tanvir.ahmed@example.com',
                'phone' => '01711223344',
                'branch_id' => $mainBranch?->id,
            ],
            [
                'name' => 'Nusrat Jahan',
                'email' => 'nusrat.jahan@example.com',
                'phone' => '01811223355',
                'branch_id' => $mainBranch?->id,
            ],
            [
                'name' => 'Arif Rahman',
                'email' => 'arif.rahman@example.com',
                'phone' => '01911223366',
                'branch_id' => $ctgBranch?->id ?? $mainBranch?->id,
            ],
            [
                'name' => 'Farhana Islam',
                'email' => 'farhana.islam@example.com',
                'phone' => '01611223377',
                'branch_id' => $sylBranch?->id ?? $mainBranch?->id,
            ],
            [
                'name' => 'Shakil Mahmud',
                'email' => 'shakil.mahmud@example.com',
                'phone' => '01511223388',
                'branch_id' => null, // Online customer
            ],
            [
                'name' => 'Sadia Akter',
                'email' => 'sadia.akter@example.com',
                'phone' => '01722334455',
                'branch_id' => $mainBranch?->id,
            ],
        ];

        $users = [];
        foreach ($customersData as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'branch_id' => $data['branch_id'],
                    'password' => Hash::make('password'),
                    'is_admin' => false,
                    'email_verified_at' => now(),
                ]
            );

            // Add default shipping address
            $user->addresses()->updateOrCreate(
                ['user_id' => $user->id, 'is_default' => true],
                [
                    'label' => 'Home',
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'address_line' => 'House '.fake()->numberBetween(1, 99).', Road '.fake()->numberBetween(1, 25),
                    'area' => 'Dhanmondi',
                    'district' => 'Dhaka',
                    'postal_code' => '1209',
                    'is_default' => true,
                ]
            );

            $users[] = $user;
        }

        // 2. Adjust one product variant to have low stock (< 5) for dashboard alert demo
        $lowStockProduct = $products->first();
        if ($lowStockProduct && $lowStockProduct->variants->isNotEmpty()) {
            $lowStockVariant = $lowStockProduct->variants->first();
            $lowStockVariant->update(['stock' => 2]);
        }

        // 3. Create a dead stock product (0 sales in last 6 months) for report demo
        $fashionCategory = Category::where('slug', 'mens-fashion')->first() ?? Category::first();
        if ($fashionCategory) {
            $deadProduct = Product::updateOrCreate(
                ['slug' => 'vintage-linen-blazer'],
                [
                    'category_id' => $fashionCategory->id,
                    'name' => 'Vintage Linen Blazer',
                    'sku' => 'BLZ-LINEN-01',
                    'short_description' => 'Tailored linen summer blazer with brass buttons.',
                    'description' => 'A classic vintage-cut jacket made from breathable 100% natural linen.',
                    'price' => 4500,
                    'cost_price' => 2700,
                    'compare_at_price' => 5200,
                    'badge' => 'Exclusive',
                    'icon' => 'shirt',
                    'tint' => 'secondary',
                    'delivery_days' => '2–4 days',
                    'delivery_note' => 'Dry clean only',
                    'cod_available' => true,
                    'specs' => [['Material', '100% Linen'], ['Cut', 'Slim Fit']],
                    'highlights' => ['Unstructured shoulders', 'Horn buttons'],
                    'rating_avg' => 0,
                    'rating_count' => 0,
                    'is_featured' => false,
                    'is_active' => true,
                    'published_at' => now()->subMonths(7),
                ]
            );

            ProductVariant::updateOrCreate(
                ['product_id' => $deadProduct->id, 'size' => '40', 'color' => 'Navy'],
                ['sku' => 'BLZ-LINEN-01-40-NVY', 'stock' => 12, 'is_active' => true]
            );
        }

        // 4. Create realistic orders across various dates & statuses
        $ordersBlueprint = [
            // TODAY: Pending Orders
            [
                'days_ago' => 0,
                'user_index' => 0,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $mainBranch,
                'discount' => 0,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(0), 'qty' => 1],
                    ['product' => $products->values()->get(1), 'qty' => 2],
                ],
            ],
            [
                'days_ago' => 0,
                'user_index' => 1,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $ctgBranch ?? $mainBranch,
                'discount' => 150,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(2) ?? $products->values()->get(0), 'qty' => 1],
                ],
            ],
            // TODAY: Confirmed Orders
            [
                'days_ago' => 0,
                'user_index' => 2,
                'status' => OrderStatus::Confirmed,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $mainBranch,
                'discount' => 0,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(1) ?? $products->values()->get(0), 'qty' => 2],
                ],
            ],
            // YESTERDAY: Shipped Orders with Tracking
            [
                'days_ago' => 1,
                'user_index' => 3,
                'status' => OrderStatus::Shipped,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $sylBranch ?? $mainBranch,
                'carrier' => 'Pathao Logistics',
                'tracking_number' => 'PT-DH-98412',
                'discount' => 100,
                'delivery' => 120,
                'items' => [
                    ['product' => $products->values()->get(0), 'qty' => 1],
                    ['product' => $products->values()->get(3) ?? $products->values()->get(0), 'qty' => 1],
                ],
            ],
            // PAST DAYS: Delivered & Paid Orders
            [
                'days_ago' => 2,
                'user_index' => 0, // Tanvir top spender
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $mainBranch,
                'carrier' => 'RedX Courier',
                'tracking_number' => 'RX-88210',
                'discount' => 200,
                'delivery' => 0,
                'items' => [
                    ['product' => $products->values()->get(1), 'qty' => 3],
                    ['product' => $products->values()->get(2) ?? $products->values()->get(0), 'qty' => 2],
                ],
            ],
            [
                'days_ago' => 4,
                'user_index' => 1,
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $ctgBranch ?? $mainBranch,
                'carrier' => 'Steadfast Courier',
                'tracking_number' => 'SF-44910',
                'discount' => 0,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(0), 'qty' => 2],
                ],
            ],
            [
                'days_ago' => 7,
                'user_index' => 4,
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::Cod,
                'branch' => null, // Online store
                'carrier' => 'Pathao Logistics',
                'tracking_number' => 'PT-OL-12847',
                'discount' => 50,
                'delivery' => 120,
                'items' => [
                    ['product' => $products->values()->get(2) ?? $products->values()->get(0), 'qty' => 1],
                ],
            ],
            [
                'days_ago' => 12,
                'user_index' => 5,
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $mainBranch,
                'carrier' => 'Paperfly',
                'tracking_number' => 'PFLY-99120',
                'discount' => 0,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(1), 'qty' => 1],
                ],
            ],
            [
                'days_ago' => 18,
                'user_index' => 0, // Tanvir repeat purchase
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $mainBranch,
                'carrier' => 'RedX Courier',
                'tracking_number' => 'RX-77312',
                'discount' => 100,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(0), 'qty' => 3],
                ],
            ],
            // Cancelled order demo
            [
                'days_ago' => 5,
                'user_index' => 2,
                'status' => OrderStatus::Cancelled,
                'payment_status' => PaymentStatus::Cancelled,
                'payment_method' => PaymentMethod::Cod,
                'branch' => $mainBranch,
                'discount' => 0,
                'delivery' => 60,
                'items' => [
                    ['product' => $products->values()->get(0), 'qty' => 1],
                ],
            ],
        ];

        $orderIndex = 1;
        foreach ($ordersBlueprint as $blueprint) {
            $customer = $users[$blueprint['user_index']];
            $placedDate = now()->subDays($blueprint['days_ago'])->setHour(rand(10, 19))->setMinute(rand(0, 59));

            $subtotal = 0;
            $itemsToCreate = [];

            foreach ($blueprint['items'] as $itemData) {
                /** @var Product|null $prod */
                $prod = $itemData['product'];
                if (! $prod) {
                    continue;
                }

                $qty = $itemData['qty'];
                $unitPrice = $prod->price;
                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;

                $variant = $prod->variants->first();

                $itemsToCreate[] = [
                    'product_id' => $prod->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $prod->name,
                    'product_slug' => $prod->slug,
                    'sku' => $variant?->sku ?? $prod->sku,
                    'size' => $variant?->size ?? 'M',
                    'color' => $variant?->color ?? 'Standard',
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'icon' => $prod->icon,
                    'tint' => $prod->tint,
                    'image' => $prod->image,
                ];
            }

            $discount = $blueprint['discount'];
            $delivery = $blueprint['delivery'];
            $total = max(0, $subtotal - $discount + $delivery);
            $orderNumber = sprintf('BM-%s-%06d', now()->format('Y'), $orderIndex++);

            $order = Order::updateOrCreate(
                ['number' => $orderNumber],
                [
                    'user_id' => $customer->id,
                    'branch_id' => $blueprint['branch']?->id,
                    'guest_token' => Str::random(40),
                    'status' => $blueprint['status'],
                    'payment_status' => $blueprint['payment_status'],
                    'payment_method' => $blueprint['payment_method'],
                    'delivery_method' => DeliveryMethod::Standard,
                    'currency' => 'BDT',
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'discount_amount' => $discount,
                    'tax_amount' => 0,
                    'delivery_charge' => $delivery,
                    'total' => $total,
                    'customer_name' => $customer->name,
                    'customer_email' => $customer->email,
                    'customer_phone' => $customer->phone,
                    'carrier' => $blueprint['carrier'] ?? null,
                    'tracking_number' => $blueprint['tracking_number'] ?? null,
                    'placed_at' => $placedDate,
                    'confirmed_at' => $blueprint['status'] !== OrderStatus::Pending ? $placedDate->copy()->addMinutes(15) : null,
                    'shipped_at' => in_array($blueprint['status'], [OrderStatus::Shipped, OrderStatus::Delivered], true) ? $placedDate->copy()->addHours(6) : null,
                    'delivered_at' => $blueprint['status'] === OrderStatus::Delivered ? $placedDate->copy()->addDays(2) : null,
                    'cancelled_at' => $blueprint['status'] === OrderStatus::Cancelled ? $placedDate->copy()->addHours(2) : null,
                ]
            );

            $order->items()->delete();
            $order->addresses()->delete();
            $order->payments()->delete();
            $order->statusHistories()->delete();

            foreach ($itemsToCreate as $item) {
                $order->items()->create($item);
            }

            // Create shipping address
            $order->addresses()->create([
                'type' => 'shipping',
                'name' => $customer->name,
                'phone' => $customer->phone,
                'address_line' => 'House 14, Road 5',
                'area' => 'Dhanmondi',
                'district' => 'Dhaka',
                'postal_code' => '1209',
            ]);

            // Create payment row
            $order->payments()->create([
                'method' => $blueprint['payment_method'],
                'gateway' => null,
                'status' => $blueprint['payment_status'],
                'amount' => $total,
                'currency' => 'BDT',
                'transaction_id' => 'BM'.now()->format('ymdHis').strtoupper(Str::random(6)),
                'paid_at' => $blueprint['payment_status'] === PaymentStatus::Paid ? $placedDate->copy()->addDays(2) : null,
            ]);

            // Create status history
            $order->statusHistories()->create([
                'status' => $blueprint['status'],
                'note' => 'Order placed and updated in demo seed.',
                'created_at' => $placedDate,
            ]);
        }

        // 5. Seed product reviews (some approved, some pending moderation)
        $reviewedProduct = $products->values()->get(0);
        if ($reviewedProduct && count($users) >= 3) {
            Review::updateOrCreate(
                ['product_id' => $reviewedProduct->id, 'user_id' => $users[0]->id],
                [
                    'rating' => 5,
                    'title' => 'Top quality fabric!',
                    'body' => 'Really happy with the stitching and comfortable fit. Recommended!',
                    'status' => ReviewStatus::Approved,
                ]
            );

            Review::updateOrCreate(
                ['product_id' => $reviewedProduct->id, 'user_id' => $users[1]->id],
                [
                    'rating' => 4,
                    'title' => 'Good value for money',
                    'body' => 'Prompt delivery and accurate size chart.',
                    'status' => ReviewStatus::Pending,
                ]
            );
        }
    }
}
