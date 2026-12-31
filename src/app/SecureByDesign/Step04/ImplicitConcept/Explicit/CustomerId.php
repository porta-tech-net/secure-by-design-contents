<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Explicit;

use InvalidArgumentException;

final readonly class CustomerId
{
    private int $value;

    public function __construct(int $value)
    {
        if ($value < 1) {
            throw new InvalidArgumentException(
                'Customer ID must be positive'
            );
        }

        $this->value = $value;
    }

    public function value(): int
    {
        return $this->value;
    }
}