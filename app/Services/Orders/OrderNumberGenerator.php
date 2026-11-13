<?php

namespace App\Services\Orders;

final class OrderNumberGenerator
{
    public function generate(int $orderId): string
    {
        $prefix = (string) config('bitmart.order_prefix', 'BM');

        return sprintf('%s-%s-%06d', $prefix, now()->format('Y'), $orderId);
    }
}
