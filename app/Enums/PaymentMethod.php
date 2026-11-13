<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case Sslcommerz = 'sslcommerz';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on Delivery',
            self::Sslcommerz => 'bKash, Nagad or Card',
        };
    }

    public function isOnline(): bool
    {
        return $this !== self::Cod;
    }
}
