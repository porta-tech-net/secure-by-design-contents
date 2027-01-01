<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\StateTransition\Unrestricted;

use App\SecureByDesign\Step05\StateTransition\Shared\OrderStatus;
use InvalidArgumentException;

final class Order
{
    private OrderStatus $status = OrderStatus::Pending;

    public function __construct(
        private readonly int $orderId
    ) {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Invalid order ID'
            );
        }
    }

    public function pay(): void
    {
        $this->status = OrderStatus::Paid;
    }

    public function ship(): void
    {
        $this->status = OrderStatus::Shipped;
    }

    public function cancel(): void
    {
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