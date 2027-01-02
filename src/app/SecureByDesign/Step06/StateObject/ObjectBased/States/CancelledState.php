<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\ObjectBased\States;

use App\SecureByDesign\Step06\StateObject\Shared\OrderStatus;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class CancelledState implements OrderState
{
    public function __construct(
        private string $reason,
        private DateTimeImmutable $cancelledAt
    ) {
        if (trim($reason) === '') {
            throw new InvalidArgumentException(
                'Cancellation reason is required.'
            );
        }
    }

    public function status(): OrderStatus
    {
        return OrderStatus::Cancelled;
    }

    public function toArray(): array
    {
        return [
            'cancellation_reason' => $this->reason,
            'cancelled_at' => $this->cancelledAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}