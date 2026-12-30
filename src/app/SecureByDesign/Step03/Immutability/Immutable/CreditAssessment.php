<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\Immutability\Immutable;

use DateTimeImmutable;

final readonly class CreditAssessment
{
    public function __construct(
        public int $customerId,
        public int $creditRating,
        public DateTimeImmutable $assessedAt,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}