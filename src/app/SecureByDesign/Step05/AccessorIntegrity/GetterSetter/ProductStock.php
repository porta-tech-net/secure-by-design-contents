<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\AccessorIntegrity\GetterSetter;

use InvalidArgumentException;

final class ProductStock
{
    private int $soldQuantity = 0;

    public function __construct(
        private readonly int $productId,
        private int $initialStock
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

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getInitialStock(): int
    {
        return $this->initialStock;
    }

    public function setInitialStock(
        int $initialStock
    ): void {
        if ($initialStock < 0) {
            throw new InvalidArgumentException(
                'Invalid initial stock'
            );
        }

        $this->initialStock = $initialStock;
    }

    public function getSoldQuantity(): int
    {
        return $this->soldQuantity;
    }

    public function setSoldQuantity(
        int $soldQuantity
    ): void {
        if ($soldQuantity < 0) {
            throw new InvalidArgumentException(
                'Invalid sold quantity'
            );
        }

        $this->soldQuantity = $soldQuantity;
    }

    public function getAvailableQuantity(): int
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
                $this->getAvailableQuantity(),
        ];
    }
}