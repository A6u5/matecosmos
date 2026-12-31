<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'uuid',
        'wc_order_id',
        'status',
        'customer_name',
        'customer_email',
        'customer_phone',
        'shipping_address',
        'items',
        'total',
        'currency',
        'mp_preference_id',
        'payment_url',
        'mp_payment_id',
        'payment_status',
        'shipping_total',
        'shipping_label',
        'shipping_zone',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'items' => 'array',
            'total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
        ];
    }
}
