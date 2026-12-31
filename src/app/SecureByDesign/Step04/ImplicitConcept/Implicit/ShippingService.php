<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Implicit;

use InvalidArgumentException;

final class ShippingService
{
    private const UNIT_WEIGHT = 500;

    public function calculateWeight(int $quantity): int
    {
        if ($quantity < 1 || $quantity > 10) {
            throw new InvalidArgumentException(
                'Order quantity must be between 1 and 10'
            );
        }

        return self::UNIT_WEIGHT * $quantity;
    }
}