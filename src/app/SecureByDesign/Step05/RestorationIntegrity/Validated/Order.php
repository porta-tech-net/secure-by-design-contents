<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\RestorationIntegrity\Validated;

use App\SecureByDesign\Step05\StateTransition\Shared\OrderStatus;
use InvalidArgumentException;
use DomainException;

final class Order
{
    private function __construct(
        private readonly int $orderId,
        private OrderStatus $status
    ) {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Invalid order ID'
            );
        }
    }

    public static function create(int $orderId): self
    {
        return new self(
            $orderId,
            OrderStatus::Pending
        );
    }

    public static function restore(
        int $orderId,
        string $status
    ): self {
        $orderStatus = OrderStatus::tryFrom($status);

        if ($orderStatus === null) {
            throw new InvalidArgumentException(
                'Invalid order status'
            );
        }

        return new self(
            $orderId,
            $orderStatus
        );
    }

    public function pay(): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException(
                'Payment is not allowed in the current state'
            );
        }

        $this->status = OrderStatus::Paid;
    }

    public function ship(): void
    {
        if ($this->status !== OrderStatus::Paid) {
            throw new DomainException(
                'Shipping is not allowed in the current state'
            );
        }

        $this->status = OrderStatus::Shipped;
    }

    public function cancel(): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException(
                'Cancellation is not allowed in the current state'
            );
        }

        $this->status = OrderStatus::Cancelled;
    }

    public function details(): array
    {
        return [
            'order_id' => $this->orderId,
            'status' => $this->status->value,
        ];
    }
}