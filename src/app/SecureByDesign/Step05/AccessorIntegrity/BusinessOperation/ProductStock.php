<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\AccessorIntegrity\BusinessOperation;

use InvalidArgumentException;
use DomainException;

final class ProductStock
{
    private int $soldQuantity = 0;

    public function __construct(
        private readonly int $productId,
        private readonly int $initialStock
    ) {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Invalid product ID'
            );
        }

        if ($initialStock < 0) {
            throw new InvalidArgumentException(
                'Invalid initial stock'
            );
        }
    }

    public function sell(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Invalid sale quantity'
            );
        }

        if ($quantity > $this->availableQuantity()) {
            throw new DomainException(
                'Insufficient stock'
            );
        }

        $this->soldQuantity += $quantity;
    }

    public function availableQuantity(): int
    {
        return $this->initialStock
            - $this->soldQuantity;
    }

    public function details(): array
    {
        return [
            'product_id' => $this->productId,
            'initial_stock' => $this->initialStock,
            'sold_quantity' => $this->soldQuantity,
            'available_quantity' =>
                $this->availableQuantity(),
        ];
    }
}