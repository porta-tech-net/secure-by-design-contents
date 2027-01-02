<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntitySnapshot\Snapshot;

use App\SecureByDesign\Step06\EntitySnapshot\Shared\Product;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class Order
{
    private int $orderId;
    private ProductSnapshot $productSnapshot;
    private int $quantity;
    private DateTimeImmutable $orderedAt;

    public function __construct(
        int $orderId,
        Product $product,
        int $quantity,
        DateTimeImmutable $orderedAt
    ) {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Order ID must be positive.'
            );
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Quantity must be positive.'
            );
        }

        $this->orderId = $orderId;

        $this->productSnapshot =
            ProductSnapshot::fromProduct($product);

        $this->quantity = $quantity;
        $this->orderedAt = $orderedAt;
    }

    public function total(): int
    {
        return $this->productSnapshot->unitPrice()
            * $this->quantity;
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'product_id' =>
                $this->productSnapshot->productId(),
            'product_name' =>
                $this->productSnapshot->name(),
            'unit_price' =>
                $this->productSnapshot->unitPrice(),
            'quantity' => $this->quantity,
            'ordered_at' => $this->orderedAt->format(
                'Y-m-d H:i:s'
            ),
            'total' => $this->total(),
        ];
    }
}