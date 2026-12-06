<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\BoundedContext\Ordering;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'step02_bounded_orders';

    protected $fillable = [
        'product_name',
        'quantity',
        'payment_method',
        'order_type',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'quantity' => 'integer',
        ];
    }
}