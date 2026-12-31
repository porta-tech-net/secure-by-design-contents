<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\DomainConcept\SeparatedChanged;

use InvalidArgumentException;

final readonly class RestockQuantity
{
    private const MINIMUM_QUANTITY = 1;

    private const MAXIMUM_QUANTITY = 100;

    private int $value;

    public function __construct(int $value)
    {
        if (
            $value < self::MINIMUM_QUANTITY ||
            $value > self::MAXIMUM_QUANTITY
        ) {
            throw new InvalidArgumentException(
                'Restock quantity must be between 1 and 100'
            );
        }

        $this->value = $value;
    }

    public function value(): int
    {
        return $this->value;
    }
}