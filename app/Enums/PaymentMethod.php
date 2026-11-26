<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Sslcommerz = 'sslcommerz';
    case Bkash = 'bkash';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on Delivery',
            self::Sslcommerz => 'SSLCommerz (Cards & Net Banking)',
            self::Bkash => 'bKash',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
