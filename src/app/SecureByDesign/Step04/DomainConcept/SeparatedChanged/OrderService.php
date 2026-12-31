<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step04\DomainConcept\SeparatedChanged;

use InvalidArgumentException;

final class OrderService
{
    private int $availableStock = 20;

    public function place(OrderQuantity $quantity): array
    {
        if ($quantity->value() > $this->availableStock) {
            throw new InvalidArgumentException(
                'Insufficient stock'
            );
        }

        $this->availableStock -= $quantity->value();

        return [
            'ordered_quantity' => $quantity->value(),
            'available_stock' => $this->availableStock,
        ];
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}