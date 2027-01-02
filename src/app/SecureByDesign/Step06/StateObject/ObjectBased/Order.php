<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\ObjectBased;

use App\SecureByDesign\Step06\StateObject\ObjectBased\States\OrderState;
use App\SecureByDesign\Step06\StateObject\ObjectBased\States\PendingState;
use App\SecureByDesign\Step06\StateObject\ObjectBased\States\PaidState;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final class Order
{
    private readonly int $orderId;
    private readonly int $total;
    private readonly DateTimeImmutable $orderedAt;

    private OrderState $state;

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

        $this->state = new PendingState();
    }

    public function pay(
        string $paymentId,
        DateTimeImmutable $paidAt
    ): void {
        if (!$this->state instanceof PendingState) {
            throw new DomainException(
                'Order cannot be paid.'
            );
        }

        $this->state = $this->state->pay(
            $paymentId,
            $paidAt,
            $this->orderedAt
        );
    }

    public function ship(
        string $trackingNumber,
        DateTimeImmutable $shippedAt
    ): void {
        if (!$this->state instanceof PaidState) {
            throw new DomainException(
                'Order cannot be shipped.'
            );
        }

        $this->state = $this->state->ship(
            $trackingNumber,
            $shippedAt
        );
    }

    public function cancel(
        string $reason,
        DateTimeImmutable $cancelledAt
    ): void {
        if (!$this->state instanceof PendingState) {
            throw new DomainException(
                'Order cannot be cancelled.'
            );
        }

        $this->state = $this->state->cancel(
            $reason,
            $cancelledAt,
            $this->orderedAt
        );
    }

    public function state(): OrderState
    {
        return $this->state;
    }

    public function toArray(): array
    {
        return array_replace(
            [
                'order_id' => $this->orderId,
                'total' => $this->total,
                'ordered_at' => $this->orderedAt->format(
                    'Y-m-d H:i:s'
                ),
                'status' => $this->state->status()->value,
                'payment_id' => null,
                'paid_at' => null,
                'tracking_number' => null,
                'shipped_at' => null,
                'cancellation_reason' => null,
                'cancelled_at' => null,
            ],
            $this->state->toArray()
        );
    }
}