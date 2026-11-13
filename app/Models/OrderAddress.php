<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'type',
    'label',
    'name',
    'phone',
    'address_line',
    'area',
    'district',
    'postal_code',
])]
class OrderAddress extends Model
{
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getLineAttribute(): string
    {
        return collect([$this->address_line, $this->area, $this->district, $this->postal_code])
            ->filter()
            ->implode(', ');
    }
}
