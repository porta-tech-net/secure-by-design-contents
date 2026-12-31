<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\DomainConcept\SeparatedChanged;

use InvalidArgumentException;

final readonly class OrderQuantity
{
    private const MINIMUM_QUANTITY = 1;

    private const MAXIMUM_QUANTITY = 10;

    private int $value;

    public function __construct(int $value)
    {
        if (
            $value < self::MINIMUM_QUANTITY ||
            $value > self::MAXIMUM_QUANTITY
        ) {
            throw new InvalidArgumentException(
                'Order quantity must be between 1 and 10'
            );
        }

        $this->value = $value;
    }

    public function value(): int
    {
        return $this->value;
    }
}