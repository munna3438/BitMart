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
            self::Sslcommerz => 'Online Payment (Cards & Mobile Banking)',
        };
    }

    public function isOnline(): bool
    {
        return $this === self::Sslcommerz;
    }
}
