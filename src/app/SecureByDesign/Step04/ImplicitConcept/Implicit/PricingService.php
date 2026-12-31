<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Implicit;

use InvalidArgumentException;

final class PricingService
{
    private const UNIT_PRICE = 800;

    public function calculate(int $quantity): int
    {
        if ($quantity < 1 || $quantity > 10) {
            throw new InvalidArgumentException(
                'Order quantity must be between 1 and 10'
            );
        }

        return self::UNIT_PRICE * $quantity;
    }
}