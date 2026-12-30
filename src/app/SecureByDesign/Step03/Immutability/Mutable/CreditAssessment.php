<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\Immutability\Mutable;

use DateTimeImmutable;

final class CreditAssessment
{
    public function __construct(
        public int $customerId,
        public int $creditRating,
        public DateTimeImmutable $assessedAt,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}