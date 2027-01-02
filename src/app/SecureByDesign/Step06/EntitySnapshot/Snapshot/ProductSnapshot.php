<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntitySnapshot\Snapshot;

use App\SecureByDesign\Step06\EntitySnapshot\Shared\Product;
use InvalidArgumentException;

final readonly class ProductSnapshot
{
    private function __construct(
        private int $productId,
        private string $name,
        private int $unitPrice
    ) {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Product ID must be positive.'
            );
        }

        if (trim($name) === '') {
            throw new InvalidArgumentException(
                'Product name is required.'
            );
        }

        if ($unitPrice <= 0) {
            throw new InvalidArgumentException(
                'Unit price must be positive.'
            );
        }
    }

    public static function fromProduct(
        Product $product
    ): self {
        return new self(
            productId: $product->productId(),
            name: $product->name(),
            unitPrice: $product->unitPrice()
        );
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