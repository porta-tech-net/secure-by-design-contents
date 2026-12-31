<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Explicit;

use App\SecureByDesign\Step04\DomainPrimitive\Immutable\OrderQuantity;

final class PricingService
{
    private const UNIT_PRICE = 800;

    public function calculate(OrderQuantity $quantity): int
    {
        return self::UNIT_PRICE * $quantity->value();
    }
}