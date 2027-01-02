<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\Relay;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class Order
{
    public function __construct(
        private int $orderId,
        private int $productId,
        private int $quantity,
        private int $unitPrice,
        private DateTimeImmutable $orderedAt
    ) {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Order ID must be positive.'
            );
        }

        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Product ID must be positive.'
            );
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Quantity must be positive.'
            );
        }

        if ($unitPrice <= 0) {
            throw new InvalidArgumentException(
                'Unit price must be positive.'
            );
        }
    }

    public function orderId(): int
    {
        return $this->orderId;
    }

    public function orderedAt(): DateTimeImmutable
    {
        return $this->orderedAt;
    }

    public function total(): int
    {
        return $this->unitPrice * $this->quantity;
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'product_id' => $this->productId,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'total' => $this->total(),
            'ordered_at' => $this->orderedAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}