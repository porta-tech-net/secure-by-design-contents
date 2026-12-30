<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\Immutability\Immutable;

use DateTimeImmutable;

final class CreditDecisionService
{
    private const MINIMUM_CREDIT_RATING = 90;

    public function allowsDeferredPayment(
        CreditAssessment $assessment,
        DateTimeImmutable $now
    ): bool {
        return $assessment->creditRating
                >= self::MINIMUM_CREDIT_RATING
            && $assessment->expiresAt > $now;
    }
}