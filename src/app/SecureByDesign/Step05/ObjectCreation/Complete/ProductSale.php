<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\ObjectCreation\Complete;

use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;
use InvalidArgumentException;

final class ProductSale
{
    private readonly int $saleId;

    private readonly int $productId;

    private readonly SalePeriod $salePeriod;

    public function __construct(
        int $saleId,
        int $productId,
        SalePeriod $salePeriod
    ) {
        if ($saleId <= 0) {
            throw new InvalidArgumentException(
                'Invalid sale ID'
            );
        }

        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Invalid product ID'
            );
        }

        $this->saleId = $saleId;
        $this->productId = $productId;
        $this->salePeriod = $salePeriod;
    }

    public function details(): array
    {
        return [
            'sale_id' => $this->saleId,
            'product_id' => $this->productId,
            'sale_period' => $this->salePeriod->details(),
        ];
    }
}