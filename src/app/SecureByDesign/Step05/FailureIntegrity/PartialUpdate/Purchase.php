<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\FailureIntegrity\PartialUpdate;

use InvalidArgumentException;
use DomainException;

final class Purchase
{
    private int $availableStock = 20;

    private int $purchasedQuantity = 0;

    private int $totalAmount = 0;

    private const UNIT_PRICE = 1000;

    private const MAX_AMOUNT = 10000;

    public function __construct(
        private readonly int $productId
    ) {
        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Invalid product ID'
            );
        }
    }

    public function purchase(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Invalid purchase quantity'
            );
        }

        if ($quantity > $this->availableStock) {
            throw new DomainException(
                'Insufficient stock'
            );
        }

        $this->availableStock -= $quantity;

        $this->purchasedQuantity += $quantity;

        $this->totalAmount +=
            $quantity * self::UNIT_PRICE;

        if ($this->totalAmount > self::MAX_AMOUNT) {
            throw new DomainException(
                'Purchase amount limit exceeded'
            );
        }
    }

    public function details(): array
    {
        return [
            'product_id' => $this->productId,
            'available_stock' => $this->availableStock,
            'purchased_quantity' => $this->purchasedQuantity,
            'total_amount' => $this->totalAmount,
        ];
    }
}