<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\ObjectBased\States;

use App\SecureByDesign\Step06\StateObject\Shared\OrderStatus;
use DateTimeImmutable;
use DomainException;

final readonly class PendingState implements OrderState
{
    public function status(): OrderStatus
    {
        return OrderStatus::Pending;
    }

    public function pay(
        string $paymentId,
        DateTimeImmutable $paidAt,
        DateTimeImmutable $orderedAt
    ): PaidState {
        if ($paidAt < $orderedAt) {
            throw new DomainException(
                'Payment cannot precede order creation.'
            );
        }

        return new PaidState(
            $paymentId,
            $paidAt
        );
    }

    public function cancel(
        string $reason,
        DateTimeImmutable $cancelledAt,
        DateTimeImmutable $orderedAt
    ): CancelledState {
        if ($cancelledAt < $orderedAt) {
            throw new DomainException(
                'Cancellation cannot precede order creation.'
            );
        }

        return new CancelledState(
            $reason,
            $cancelledAt
        );
    }

    public function toArray(): array
    {
        return [];
    }
}