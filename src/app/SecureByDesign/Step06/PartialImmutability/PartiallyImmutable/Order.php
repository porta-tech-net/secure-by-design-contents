<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\PartialImmutability\PartiallyImmutable;

use App\SecureByDesign\Step06\PartialImmutability\Shared\OrderStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use DomainException;

final class Order
{
    private readonly int $orderId;
    private readonly int $productId;
    private readonly int $unitPrice;
    private readonly int $quantity;
    private readonly DateTimeImmutable $orderedAt;

    private OrderStatus $status;

    public function __construct(
        int $orderId,
        int $productId,
        int $unitPrice,
        int $quantity,
        DateTimeImmutable $orderedAt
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

        if ($unitPrice <= 0) {
            throw new InvalidArgumentException(
                'Unit price must be positive.'
            );
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Quantity must be positive.'
            );
        }

        $this->orderId = $orderId;
        $this->productId = $productId;
        $this->unitPrice = $unitPrice;
        $this->quantity = $quantity;
        $this->orderedAt = $orderedAt;

        $this->status = OrderStatus::Pending;
    }

    public function pay(): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException(
                'Order cannot be paid.'
            );
        }

        $this->status = OrderStatus::Paid;
    }

    public function ship(): void
    {
        if ($this->status !== OrderStatus::Paid) {
            throw new DomainException(
                'Order cannot be shipped.'
            );
        }

        $this->status = OrderStatus::Shipped;
    }

    public function cancel(): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException(
                'Order cannot be cancelled.'
            );
        }

        $this->status = OrderStatus::Cancelled;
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
            'unit_price' => $this->unitPrice,
            'quantity' => $this->quantity,
            'ordered_at' => $this->orderedAt->format(
                'Y-m-d H:i:s'
            ),
            'status' => $this->status->value,
            'total' => $this->total(),
        ];
    }
}