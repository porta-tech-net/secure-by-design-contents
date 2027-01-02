<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\PersistenceIntegrity\Shared;

use DomainException;
use InvalidArgumentException;

final class Order
{
    private function __construct(
        private readonly int $orderId,
        private readonly int $total,
        private OrderStatus $status,
        private ?string $paymentId,
        private ?string $cancellationReason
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

        $this->assertIntegrity();
    }

    public static function create(
        int $orderId,
        int $total
    ): self {
        return new self(
            orderId: $orderId,
            total: $total,
            status: OrderStatus::Pending,
            paymentId: null,
            cancellationReason: null
        );
    }

    public static function restore(
        int $orderId,
        int $total,
        OrderStatus $status,
        ?string $paymentId,
        ?string $cancellationReason
    ): self {
        return new self(
            orderId: $orderId,
            total: $total,
            status: $status,
            paymentId: $paymentId,
            cancellationReason: $cancellationReason
        );
    }

    private function assertIntegrity(): void
    {
        $valid = match ($this->status) {
            OrderStatus::Pending =>
                $this->paymentId === null &&
                $this->cancellationReason === null,

            OrderStatus::Paid =>
                $this->paymentId !== null &&
                trim($this->paymentId) !== '' &&
                $this->cancellationReason === null,

            OrderStatus::Cancelled =>
                $this->paymentId === null &&
                $this->cancellationReason !== null &&
                trim($this->cancellationReason) !== '',
        };

        if (!$valid) {
            throw new DomainException(
                'Order state is inconsistent.'
            );
        }
    }

    public function pay(string $paymentId): void
    {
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

        $this->paymentId = $paymentId;

        $this->status = OrderStatus::Paid;
    }

    public function cancel(string $reason): void
    {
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

        $this->cancellationReason = $reason;

        $this->status = OrderStatus::Cancelled;
    }

    public function orderId(): int
    {
        return $this->orderId;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'total' => $this->total,
            'status' => $this->status->value,
            'payment_id' => $this->paymentId,
            'cancellation_reason' =>
                $this->cancellationReason,
        ];
    }
}