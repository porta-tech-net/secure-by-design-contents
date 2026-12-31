<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Implicit;

use InvalidArgumentException;

final class OrderService
{
    private const MINIMUM_QUANTITY = 1;
    private const MAXIMUM_QUANTITY = 10;

    private int $availableStock = 20;

    public function place(
        int $customerId,
        int $quantity
    ): array {
        if ($customerId < 1) {
            throw new InvalidArgumentException(
                'Customer ID must be positive'
            );
        }

        if (
            $quantity < self::MINIMUM_QUANTITY
            || $quantity > self::MAXIMUM_QUANTITY
        ) {
            throw new InvalidArgumentException(
                'Order quantity must be between 1 and 10'
            );
        }

        if ($quantity > $this->availableStock) {
            throw new InvalidArgumentException(
                'Insufficient stock'
            );
        }

        $this->availableStock -= $quantity;

        return [
            'customer_id' => $customerId,
            'quantity' => $quantity,
            'available_stock' => $this->availableStock,
        ];
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}