<?php

use App\Support\Money;

test('money formats integer taka', function () {
    expect(Money::format(1490))->toBe('৳1,490');
    expect(Money::formatWithSign(-60))->toBe('−৳60');
});
