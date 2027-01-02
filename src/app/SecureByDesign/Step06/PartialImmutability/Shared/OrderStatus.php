<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\PartialImmutability\Shared;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';
}