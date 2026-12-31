<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\ImplicitConcept\Explicit;

use App\SecureByDesign\Step04\DomainPrimitive\Immutable\OrderQuantity;
use InvalidArgumentException;

final class OrderService
{
    private int $availableStock = 20;

    public function place(
        CustomerId $customerId,
        OrderQuantity $quantity
    ): array {
        if ($quantity->value() > $this->availableStock) {
            throw new InvalidArgumentException(
                'Insufficient stock'
            );
        }

        $this->availableStock -= $quantity->value();

        return [
            'customer_id' => $customerId->value(),
            'quantity' => $quantity->value(),
            'available_stock' => $this->availableStock,
        ];
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}