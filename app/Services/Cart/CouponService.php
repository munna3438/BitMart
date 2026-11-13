<?php

namespace App\Services\Cart;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Support\Money;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CouponService
{
    public function find(string $code): Coupon
    {
        $coupon = Coupon::available()
            ->where('code', Str::upper(trim($code)))
            ->first();

        if (! $coupon) {
            throw ValidationException::withMessages([
                'coupon' => 'That promo code is not valid or has expired.',
            ]);
        }

        return $coupon;
    }

    public function isActive(Coupon $coupon): bool
    {
        if (! $coupon->is_active) {
            return false;
        }

        if ($coupon->starts_at && $coupon->starts_at->isFuture()) {
            return false;
        }

        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            return false;
        }

        return ! $coupon->hasReachedUsageLimit();
    }

    public function isValid(Coupon $coupon, int $subtotal): bool
    {
        return $this->isActive($coupon) && $subtotal >= $coupon->minimum_subtotal;
    }

    public function assertApplicable(Coupon $coupon, int $subtotal): void
    {
        if (! $this->isActive($coupon)) {
            throw ValidationException::withMessages([
                'coupon' => 'That promo code is not valid or has expired.',
            ]);
        }

        if ($subtotal < $coupon->minimum_subtotal) {
            throw ValidationException::withMessages([
                'coupon' => 'Spend at least '.Money::format($coupon->minimum_subtotal).' to use this code.',
            ]);
        }
    }

    public function discountFor(Coupon $coupon, int $subtotal): int
    {
        $discount = match ($coupon->type) {
            CouponType::Percentage => intdiv($subtotal * $coupon->value, 100),
            CouponType::Fixed => $coupon->value,
        };

        if ($coupon->maximum_discount !== null) {
            $discount = min($discount, $coupon->maximum_discount);
        }

        return max(0, min($discount, $subtotal));
    }

    public function label(Coupon $coupon): string
    {
        return match ($coupon->type) {
            CouponType::Percentage => $coupon->value.'% off',
            CouponType::Fixed => Money::format($coupon->value).' off',
        };
    }
}
