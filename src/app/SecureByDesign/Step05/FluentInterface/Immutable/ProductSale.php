<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\FluentInterface\Immutable;

use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;
use App\SecureByDesign\Step05\FluentInterface\Shared\SaleRules;

final readonly class ProductSale
{
    public function __construct(
        private int $saleId,
        private int $productId,
        private SalePeriod $salePeriod,
        private ?int $discountRate = null,
        private ?int $purchaseLimit = null,
        private ?string $campaignCode = null
    ) {
        SaleRules::validateIds(
            $saleId,
            $productId
        );

        SaleRules::validateDiscount($discountRate);
        SaleRules::validatePurchaseLimit($purchaseLimit);
        SaleRules::validateCampaignCode($campaignCode);
    }

    public function withDiscountRate(
        int $discountRate
    ): self {
        return new self(
            $this->saleId,
            $this->productId,
            $this->salePeriod,
            $discountRate,
            $this->purchaseLimit,
            $this->campaignCode
        );
    }

    public function withPurchaseLimit(
        int $purchaseLimit
    ): self {
        return new self(
            $this->saleId,
            $this->productId,
            $this->salePeriod,
            $this->discountRate,
            $purchaseLimit,
            $this->campaignCode
        );
    }

    public function withCampaignCode(
        string $campaignCode
    ): self {
        return new self(
            $this->saleId,
            $this->productId,
            $this->salePeriod,
            $this->discountRate,
            $this->purchaseLimit,
            $campaignCode
        );
    }

    public function details(): array
    {
        return [
            'sale_id' => $this->saleId,
            'product_id' => $this->productId,
            'sale_period' => $this->salePeriod->details(),
            'discount_rate' => $this->discountRate,
            'purchase_limit' => $this->purchaseLimit,
            'campaign_code' => $this->campaignCode,
        ];
    }
}