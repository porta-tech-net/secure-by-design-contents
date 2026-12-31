<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Explicit;

use App\SecureByDesign\Step04\DomainPrimitive\Immutable\OrderQuantity;

final class ShippingService
{
    private const UNIT_WEIGHT = 500;

    public function calculateWeight(OrderQuantity $quantity): int
    {
        return self::UNIT_WEIGHT * $quantity->value();
    }
}