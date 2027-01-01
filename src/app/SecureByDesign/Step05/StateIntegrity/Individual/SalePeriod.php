<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\StateIntegrity\Individual;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;

final readonly class SalePeriod
{
    public function __construct(
        private SaleDate $startDate,
        private SaleDate $endDate
    ) {
    }

    public function details(): array
    {
        return [
            'start_date' => $this->startDate->value(),
            'end_date' => $this->endDate->value(),
        ];
    }
}