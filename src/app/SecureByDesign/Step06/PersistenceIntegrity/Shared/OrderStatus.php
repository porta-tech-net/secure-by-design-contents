<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\PersistenceIntegrity\Shared;

enum OrderStatus: string
{
    case Pending = 'pending';

    case Paid = 'paid';

    case Cancelled = 'cancelled';
}