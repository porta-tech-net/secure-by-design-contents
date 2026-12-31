<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ReadOnce\Normal;

use InvalidArgumentException;

final readonly class PlainPassword
{
    private string $value;

    public function __construct(string $value)
    {
        if ($value === '') {
            throw new InvalidArgumentException(
                'Password must not be empty'
            );
        }

        $this->value = $value;
    }

    public function value(): string
    {
        return $this->value;
    }
}