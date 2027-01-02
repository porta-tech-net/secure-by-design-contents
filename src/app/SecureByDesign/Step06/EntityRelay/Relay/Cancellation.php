<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\Relay;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final readonly class Cancellation
{
    private function __construct(
        private int $orderId,
        private string $reason,
        private DateTimeImmutable $cancelledAt
    ) {
    }

    public static function fromOrder(
        Order $order,
        string $reason,
        DateTimeImmutable $cancelledAt
    ): self {
        if (trim($reason) === '') {
            throw new InvalidArgumentException(
                'Cancellation reason is required.'
            );
        }

        if ($cancelledAt < $order->orderedAt()) {
            throw new DomainException(
                'Cancellation cannot precede order creation.'
            );
        }

        return new self(
            orderId: $order->orderId(),
            reason: $reason,
            cancelledAt: $cancelledAt
        );
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'cancellation_reason' => $this->reason,
            'cancelled_at' => $this->cancelledAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}