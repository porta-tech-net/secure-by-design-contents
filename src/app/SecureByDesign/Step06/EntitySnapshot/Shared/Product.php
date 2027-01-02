<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntitySnapshot\Shared;

use InvalidArgumentException;

final class Product
{
    private readonly int $productId;

    private string $name;
    private int $unitPrice;

    public function __construct(
        int $productId,
        string $name,
        int $unitPrice
    ) {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Product ID must be positive.'
            );
        }

        $this->productId = $productId;

        $this->rename($name);
        $this->changePrice($unitPrice);
    }

    public function rename(string $name): void
    {
        if (trim($name) === '') {
            throw new InvalidArgumentException(
                'Product name is required.'
            );
        }

        $this->name = $name;
    }

    public function changePrice(int $unitPrice): void
    {
        if ($unitPrice <= 0) {
            throw new InvalidArgumentException(
                'Unit price must be positive.'
            );
        }

        $this->unitPrice = $unitPrice;
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function unitPrice(): int
    {
        return $this->unitPrice;
    }

    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'name' => $this->name,
            'unit_price' => $this->unitPrice,
        ];
    }
}