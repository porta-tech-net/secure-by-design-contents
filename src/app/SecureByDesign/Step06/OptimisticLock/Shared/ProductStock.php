<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\OptimisticLock\Shared;

use DomainException;
use InvalidArgumentException;

final class ProductStock
{
    private readonly string $originalStatus;

    public function __construct(
        private readonly int $productId,
        private int $quantity,
        private readonly int $version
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

        if ($version <= 0) {
            throw new InvalidArgumentException(
                'Version must be positive.'
            );
        }

        $this->originalStatus = $this->status();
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

    public function version(): int
    {
        return $this->version;
    }

    public function originalStatus(): string
    {
        return $this->originalStatus;
    }

    public function status(): string
    {
        return $this->quantity > 0
            ? 'available'
            : 'sold_out';
    }

    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
            'status' => $this->status(),
            'version' => $this->version,
        ];
    }
}