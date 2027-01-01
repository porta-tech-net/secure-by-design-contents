<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\BuilderPattern;

use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;
use App\SecureByDesign\Step05\FluentInterface\Shared\SaleRules;
use App\SecureByDesign\Step05\FluentInterface\Constructor\ProductSale;
use LogicException;

final class ProductSaleBuilder
{
    private ?int $saleId = null;

    private ?int $productId = null;

    private ?SalePeriod $salePeriod = null;

    private ?int $discountRate = null;

    private ?int $purchaseLimit = null;

    private ?string $campaignCode = null;

    public function withSaleId(int $saleId): self
    {
        $this->saleId = $saleId;

        return $this;
    }

    public function withProductId(int $productId): self
    {
        $this->productId = $productId;

        return $this;
    }

    public function withSalePeriod(
        SalePeriod $salePeriod
    ): self {
        $this->salePeriod = $salePeriod;

        return $this;
    }

    public function withDiscountRate(
        int $discountRate
    ): self {
        SaleRules::validateDiscount($discountRate);

        $this->discountRate = $discountRate;

        return $this;
    }

    public function withPurchaseLimit(
        int $purchaseLimit
    ): self {
        SaleRules::validatePurchaseLimit($purchaseLimit);

        $this->purchaseLimit = $purchaseLimit;

        return $this;
    }

    public function withCampaignCode(
        string $campaignCode
    ): self {
        SaleRules::validateCampaignCode($campaignCode);

        $this->campaignCode = $campaignCode;

        return $this;
    }

    public function build(): ProductSale
    {
        if (
            $this->saleId === null ||
            $this->productId === null ||
            $this->salePeriod === null
        ) {
            throw new LogicException(
                'Required sale information is missing'
            );
        }

        return new ProductSale(
            saleId: $this->saleId,
            productId: $this->productId,
            salePeriod: $this->salePeriod,
            discountRate: $this->discountRate,
            purchaseLimit: $this->purchaseLimit,
            campaignCode: $this->campaignCode
        );
    }
}