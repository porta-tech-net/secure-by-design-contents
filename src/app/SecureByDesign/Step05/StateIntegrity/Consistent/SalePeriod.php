<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\StateIntegrity\Consistent;

use App\SecureByDesign\Step05\StateIntegrity\Shared\SaleDate;
use InvalidArgumentException;

final readonly class SalePeriod
{
    public function __construct(
        private SaleDate $startDate,
        private SaleDate $endDate
    ) {
        if ($endDate->isBefore($startDate)) {
            throw new InvalidArgumentException(
                'Sale end date must not be before start date'
            );
        }
    }

    public function details(): array
    {
        return [
            'start_date' => $this->startDate->value(),
            'end_date' => $this->endDate->value(),
        ];
    }
}