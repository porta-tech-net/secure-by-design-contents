<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\BoundedContext\CreditManagement;

final class CreditManagementService implements DeferredPaymentPermission
{
    private const MINIMUM_CREDIT_RATING = 90;

    public function allowsDeferredPayment(
        int $customerId
    ): bool {
        $assessment = CreditAssessment::query()
            ->where('customer_id', $customerId)
            ->first();

        if (
            $assessment === null
            || $assessment->credit_rating === null
            || $assessment->credit_assessed_at === null
            || $assessment->credit_expires_at === null
            || $assessment->credit_rating < self::MINIMUM_CREDIT_RATING
            || $assessment->credit_expires_at <= now()
        ) {
            return false;
        }

        return true;
    }
}