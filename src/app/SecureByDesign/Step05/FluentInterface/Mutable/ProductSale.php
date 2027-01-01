<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\FluentInterface\Mutable;

use App\SecureByDesign\Step05\StateIntegrity\Consistent\SalePeriod;
use App\SecureByDesign\Step05\FluentInterface\Shared\SaleRules;

final class ProductSale
{
    private ?int $discountRate = null;

    private ?int $purchaseLimit = null;

    private ?string $campaignCode = null;

    public function __construct(
        private readonly int $saleId,
        private readonly int $productId,
        private readonly SalePeriod $salePeriod
    ) {
        SaleRules::validateIds(
            $saleId,
            $productId
        );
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