<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Sale = 'sale';
    case Restore = 'restore';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Sale',
            self::Restore => 'Restore',
            self::Adjustment => 'Adjustment',
        };
    }

    /**
     * Movements recorded against an order are reversed when it is cancelled.
     */
    public function reverses(): ?self
    {
        return match ($this) {
            self::Sale => self::Restore,
            self::Restore => self::Sale,
            self::Adjustment => null,
        };
    }
}
