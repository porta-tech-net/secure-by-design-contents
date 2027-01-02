<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\EnumBased;

use App\SecureByDesign\Step06\StateObject\Shared\OrderStatus;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final class Order
{
    private readonly int $orderId;
    private readonly int $total;
    private readonly DateTimeImmutable $orderedAt;

    private OrderStatus $status;

    private ?string $paymentId = null;
    private ?DateTimeImmutable $paidAt = null;

    private ?string $trackingNumber = null;
    private ?DateTimeImmutable $shippedAt = null;

    private ?string $cancellationReason = null;
    private ?DateTimeImmutable $cancelledAt = null;

    public function __construct(
        int $orderId,
        int $total,
        DateTimeImmutable $orderedAt
    ) {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Order ID must be positive.'
            );
        }

        if ($total <= 0) {
            throw new InvalidArgumentException(
                'Total must be positive.'
            );
        }

        $this->orderId = $orderId;
        $this->total = $total;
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

        if (
            $this->paymentId === null ||
            $this->paidAt === null
        ) {
            throw new DomainException(
                'Payment information is incomplete.'
            );
        }

        if (trim($trackingNumber) === '') {
            throw new InvalidArgumentException(
                'Tracking number is required.'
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

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'total' => $this->total,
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
            'cancellation_reason' => $this->cancellationReason,
            'cancelled_at' => $this->cancelledAt?->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}