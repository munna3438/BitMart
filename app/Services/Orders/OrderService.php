<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\CouponService;
use App\Services\Inventory\InventoryService;
use App\Services\Notifications\OrderNotifier;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OrderService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CouponService $coupons,
        private readonly InventoryService $inventory,
        private readonly PaymentService $payments,
        private readonly OrderNumberGenerator $numbers,
        private readonly OrderNotifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function place(array $data, ?User $user = null): Order
    {
        $cart = $this->cart->current(false);
        $lines = $cart ? $this->cart->lines($cart) : [];

        if ($lines === []) {
            throw ValidationException::withMessages([
                'cart' => 'Your cart is empty. Add a product before checking out.',
            ]);
        }

        $paymentMethod = PaymentMethod::from($data['payment_method']);
        $summary = $this->cart->summary($cart, $data['delivery_method']);
        $coupon = $this->resolveCoupon($cart?->coupon_id, $summary['subtotal']);

        $guestToken = $user ? null : Str::random(48);

        return DB::transaction(function () use (
            $data,
            $user,
            $cart,
            $lines,
            $summary,
            $coupon,
            $paymentMethod,
            $guestToken,
        ): Order {
            $order = Order::create([
                'number' => 'TMP-'.Str::uuid(),
                'user_id' => $user?->id,
                'guest_token' => $guestToken,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'payment_method' => $paymentMethod,
                'delivery_method' => $data['delivery_method'],
                'currency' => 'BDT',
                'subtotal' => $summary['subtotal'],
                'discount' => $summary['discount'],
                'discount_amount' => $summary['discount'],
                'tax_amount' => 0,
                'branch_id' => $data['branch_id'] ?? $user?->branch_id,
                'delivery_charge' => $summary['delivery'],
                'total' => $summary['total'],
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'customer_name' => $data['name'],
                'customer_email' => $data['email'],
                'customer_phone' => $data['phone'],
                'note' => $data['note'] ?? null,
                'placed_at' => now(),
            ]);

            $order->update(['number' => $this->numbers->generate($order->id)]);

            $variants = ProductVariant::query()
                ->whereIn('id', collect($lines)->pluck('variantId')->filter())
                ->get()
                ->keyBy('id');

            foreach ($lines as $line) {
                $variant = $variants->get($line['variantId']);

                $order->items()->create([
                    'product_id' => $line['productId'],
                    'product_variant_id' => $variant?->id,
                    'product_name' => $line['name'],
                    'product_slug' => $line['slug'],
                    'sku' => $variant?->sku,
                    'size' => $line['size'],
                    'color' => $line['color'],
                    'unit_price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['lineTotal'],
                    'icon' => $line['icon'],
                    'tint' => $line['tint'],
                    'image' => $line['image'],
                ]);
            }

            $order->addresses()->create([
                'type' => 'shipping',
                'name' => $data['name'],
                'phone' => $data['address_phone'],
                'address_line' => $data['address'],
                'area' => $data['area'],
                'district' => $data['district'],
                'postal_code' => $data['postal_code'] ?? null,
            ]);

            $order->statusHistories()->create([
                'status' => OrderStatus::Pending,
                'note' => 'Order placed.',
                'user_id' => $user?->id,
            ]);

            $this->inventory->commitSale($order, $lines, $user);

            if ($coupon) {
                $coupon->increment('used_count');

                $coupon->redemptions()->create([
                    'user_id' => $user?->id,
                    'session_id' => $user ? null : $cart?->session_id,
                    'order_id' => $order->id,
                    'amount' => $summary['discount'],
                ]);
            }

            $this->payments->createForOrder($order, $paymentMethod);

            if ($user && ($data['save_address'] ?? false)) {
                $this->saveAddress($user, $data);
            }

            $this->cart->clear($cart);

            DB::afterCommit(fn () => $this->notifier->orderPlaced($order));

            return $order;
        });
    }

    private function resolveCoupon(?int $couponId, int $subtotal): ?Coupon
    {
        if (! $couponId) {
            return null;
        }

        $coupon = Coupon::query()->whereKey($couponId)->lockForUpdate()->first();

        if (! $coupon || ! $this->coupons->isValid($coupon, $subtotal)) {
            throw ValidationException::withMessages([
                'coupon' => 'Your promo code is no longer valid. Please review your cart.',
            ]);
        }

        return $coupon;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveAddress(User $user, array $data): void
    {
        $user->addresses()->firstOrCreate(
            [
                'address_line' => $data['address'],
                'area' => $data['area'],
                'district' => $data['district'],
            ],
            [
                'name' => $data['name'],
                'phone' => $data['address_phone'],
                'postal_code' => $data['postal_code'] ?? null,
                'is_default' => $user->addresses()->count() === 0,
            ],
        );
    }
}
