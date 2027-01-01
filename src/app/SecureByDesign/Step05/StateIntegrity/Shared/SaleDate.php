<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\StateIntegrity\Shared;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class SaleDate
{
    private DateTimeImmutable $value;

    public function __construct(string $value)
    {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        if (
            $date === false ||
            $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException(
                'Invalid sale date'
            );
        }

        $this->value = $date;
    }

    public function value(): string
    {
        return $this->value->format('Y-m-d');
    }

    public function isBefore(self $other): bool
    {
        return $this->value < $other->value;
    }
}