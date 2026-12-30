<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\Validation\ControllerOnly;

use InvalidArgumentException;

final class OrderService
{
    private int $availableStock = 20;

    public function place(int $quantity): bool
    {
        if ($quantity > $this->availableStock) {
            throw new InvalidArgumentException(
                'Insufficient stock'
            );
        }

        $this->availableStock -= $quantity;

        return true;
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}