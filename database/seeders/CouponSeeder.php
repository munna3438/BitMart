<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'EID2026',
                'type' => CouponType::Percentage,
                'value' => 10,
                'minimum_subtotal' => 0,
                'maximum_discount' => 500,
            ],
            [
                'code' => 'BITMART10',
                'type' => CouponType::Percentage,
                'value' => 10,
                'minimum_subtotal' => 0,
                'maximum_discount' => 500,
            ],
            [
                'code' => 'SAVE100',
                'type' => CouponType::Fixed,
                'value' => 100,
                'minimum_subtotal' => 1000,
                'maximum_discount' => null,
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(
                ['code' => $coupon['code']],
                [
                    ...$coupon,
                    'usage_limit' => null,
                    'used_count' => 0,
                    'starts_at' => null,
                    'ends_at' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
