<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\FluentInterface\Shared;

use InvalidArgumentException;

final class SaleRules
{
    public static function validateIds(
        int $saleId,
        int $productId
    ): void {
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
    }

    public static function validateDiscount(
        ?int $discountRate
    ): void {
        if (
            $discountRate !== null &&
            ($discountRate < 1 || $discountRate > 50)
        ) {
            throw new InvalidArgumentException(
                'Invalid discount rate'
            );
        }
    }

    public static function validatePurchaseLimit(
        ?int $purchaseLimit
    ): void {
        if (
            $purchaseLimit !== null &&
            ($purchaseLimit < 1 || $purchaseLimit > 10)
        ) {
            throw new InvalidArgumentException(
                'Invalid purchase limit'
            );
        }
    }

    public static function validateCampaignCode(
        ?string $campaignCode
    ): void {
        if (
            $campaignCode !== null &&
            preg_match(
                '/\A[A-Z0-9-]{1,20}\z/',
                $campaignCode
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid campaign code'
            );
        }
    }
}