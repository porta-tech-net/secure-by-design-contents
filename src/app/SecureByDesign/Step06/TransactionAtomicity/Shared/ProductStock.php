<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\TransactionAtomicity\Shared;

use DomainException;
use InvalidArgumentException;

final class ProductStock
{
    public function __construct(
        private readonly int $productId,
        private int $quantity
    ) {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Product ID must be positive.'
            );
        }

        if ($quantity < 0) {
            throw new InvalidArgumentException(
                'Stock cannot be negative.'
            );
        }
    }

    public function sell(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Order quantity must be positive.'
            );
        }

        if ($quantity > $this->quantity) {
            throw new DomainException(
                'Insufficient stock.'
            );
        }

        $this->quantity -= $quantity;
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
        ];
    }
}