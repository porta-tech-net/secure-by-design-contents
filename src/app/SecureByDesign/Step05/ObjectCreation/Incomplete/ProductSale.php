<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\ObjectCreation\Incomplete;

use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;
use InvalidArgumentException;

final class ProductSale
{
    private ?int $saleId = null;

    private ?int $productId = null;

    private ?SalePeriod $salePeriod = null;

    public function setSaleId(int $saleId): void
    {
        if ($saleId <= 0) {
            throw new InvalidArgumentException(
                'Invalid sale ID'
            );
        }

        $this->saleId = $saleId;
    }

    public function setProductId(int $productId): void
    {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Invalid product ID'
            );
        }

        $this->productId = $productId;
    }

    public function setSalePeriod(
        SalePeriod $salePeriod
    ): void {
        $this->salePeriod = $salePeriod;
    }

    public function details(): array
    {
        return [
            'sale_id' => $this->saleId,
            'product_id' => $this->productId,
            'sale_period' => $this->salePeriod?->details(),
        ];
    }
}