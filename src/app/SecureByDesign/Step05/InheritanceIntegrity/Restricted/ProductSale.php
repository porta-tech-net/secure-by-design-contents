<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\InheritanceIntegrity\Restricted;

use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;
use App\SecureByDesign\Step05\FluentInterface\Shared\SaleRules;
use InvalidArgumentException;

final class ProductSale
{
    public function __construct(
        private readonly int $saleId,
        private readonly int $productId,
        private readonly SalePeriod $salePeriod,
        private readonly int $discountRate
    ) {
        SaleRules::validateIds(
            $saleId,
            $productId
        );

        $this->validateDiscountRate(
            $discountRate
        );
    }

    protected function validateDiscountRate(
        int $discountRate
    ): void {
        if (
            $discountRate < 1 ||
            $discountRate > 50
        ) {
            throw new InvalidArgumentException(
                'Invalid discount rate'
            );
        }
    }

    public function details(): array
    {
        return [
            'sale_id' => $this->saleId,
            'product_id' => $this->productId,
            'sale_period' => $this->salePeriod->details(),
            'discount_rate' => $this->discountRate,
        ];
    }
}