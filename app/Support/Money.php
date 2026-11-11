<?php

namespace App\Support;

final class Money
{
    public static function format(int $amount): string
    {
        return '৳'.number_format($amount);
    }

    public static function formatWithSign(int $amount): string
    {
        return ($amount < 0 ? '−' : '').self::format(abs($amount));
    }
}
