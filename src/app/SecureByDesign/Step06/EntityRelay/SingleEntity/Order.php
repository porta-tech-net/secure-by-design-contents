<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\SingleEntity;

use App\SecureByDesign\Step06\EntityRelay\Shared\OrderStatus;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final class Order
{
    // 注文情報
    private readonly int $orderId;
    private readonly int $productId;
    private readonly int $quantity;
    private readonly int $unitPrice;
    private readonly DateTimeImmutable $orderedAt;

    // 現在の状態
    private OrderStatus $status;

    // 支払い情報
    private ?string $paymentId = null;
    private ?DateTimeImmutable $paidAt = null;

    // 発送情報
    private ?string $trackingNumber = null;
    private ?DateTimeImmutable $shippedAt = null;

    // 返品情報
    private ?string $returnId = null;
    private ?string $returnReason = null;
    private ?DateTimeImmutable $returnedAt = null;

    // キャンセル情報
    private ?string $cancellationReason = null;
    private ?DateTimeImmutable $cancelledAt = null;

    public function __construct(
        int $orderId,
        int $productId,
        int $quantity,
        int $unitPrice,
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

        $this->orderId = $orderId;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
        $this->orderedAt = $orderedAt;

        $this->status = OrderStatus::Pending;
    }

    public function pay(
        string $paymentId,
        DateTimeImmutable $paidAt
    ): void {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException(
                'Order cannot be paid.'
            );
        }

        if (trim($paymentId) === '') {
            throw new InvalidArgumentException(
                'Payment ID is required.'
            );
        }

        if ($paidAt < $this->orderedAt) {
            throw new DomainException(
                'Payment cannot precede order creation.'
            );
        }

        $this->paymentId = $paymentId;
        $this->paidAt = $paidAt;
        $this->status = OrderStatus::Paid;
    }

    public function ship(
        string $trackingNumber,
        DateTimeImmutable $shippedAt
    ): void {
        if ($this->status !== OrderStatus::Paid) {
            throw new DomainException(
                'Order cannot be shipped.'
            );
        }

        if (trim($trackingNumber) === '') {
            throw new InvalidArgumentException(
                'Tracking number is required.'
            );
        }

        if (
            $this->paymentId === null ||
            $this->paidAt === null
        ) {
            throw new DomainException(
                'Payment information is incomplete.'
            );
        }

        if ($shippedAt < $this->paidAt) {
            throw new DomainException(
                'Shipment cannot precede payment.'
            );
        }

        $this->trackingNumber = $trackingNumber;
        $this->shippedAt = $shippedAt;
        $this->status = OrderStatus::Shipped;
    }

    public function returnOrder(
        string $returnId,
        string $reason,
        DateTimeImmutable $returnedAt
    ): void {
        if ($this->status !== OrderStatus::Shipped) {
            throw new DomainException(
                'Order cannot be returned.'
            );
        }

        if (trim($returnId) === '') {
            throw new InvalidArgumentException(
                'Return ID is required.'
            );
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException(
                'Return reason is required.'
            );
        }

        if (
            $this->trackingNumber === null ||
            $this->shippedAt === null
        ) {
            throw new DomainException(
                'Shipment information is incomplete.'
            );
        }

        if ($returnedAt < $this->shippedAt) {
            throw new DomainException(
                'Return cannot precede shipment.'
            );
        }

        $this->returnId = $returnId;
        $this->returnReason = $reason;
        $this->returnedAt = $returnedAt;
        $this->status = OrderStatus::Returned;
    }

    public function cancel(
        string $reason,
        DateTimeImmutable $cancelledAt
    ): void {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException(
                'Order cannot be cancelled.'
            );
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException(
                'Cancellation reason is required.'
            );
        }

        if ($cancelledAt < $this->orderedAt) {
            throw new DomainException(
                'Cancellation cannot precede order creation.'
            );
        }

        $this->cancellationReason = $reason;
        $this->cancelledAt = $cancelledAt;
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
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'total' => $this->total(),
            'ordered_at' => $this->orderedAt->format(
                'Y-m-d H:i:s'
            ),
            'status' => $this->status->value,

            'payment_id' => $this->paymentId,
            'paid_at' => $this->paidAt?->format(
                'Y-m-d H:i:s'
            ),

            'tracking_number' => $this->trackingNumber,
            'shipped_at' => $this->shippedAt?->format(
                'Y-m-d H:i:s'
            ),

            'return_id' => $this->returnId,
            'return_reason' => $this->returnReason,
            'returned_at' => $this->returnedAt?->format(
                'Y-m-d H:i:s'
            ),

            'cancellation_reason' =>
                $this->cancellationReason,
            'cancelled_at' => $this->cancelledAt?->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}