<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\InheritanceIntegrity\Extensible;

use InvalidArgumentException;

final class SpecialProductSale extends ProductSale
{
    protected function validateDiscountRate(
        int $discountRate
    ): void {
        if (
            $discountRate < 1 ||
            $discountRate > 100
        ) {
            throw new InvalidArgumentException(
                'Invalid special discount rate'
            );
        }
    }
}