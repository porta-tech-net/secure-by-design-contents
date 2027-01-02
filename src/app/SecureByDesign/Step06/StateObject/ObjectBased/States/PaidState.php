<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\ObjectBased\States;

use App\SecureByDesign\Step06\StateObject\Shared\OrderStatus;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class PaidState implements OrderState
{
    public function __construct(
        private string $paymentId,
        private DateTimeImmutable $paidAt
    ) {
        if (trim($paymentId) === '') {
            throw new InvalidArgumentException(
                'Payment ID is required.'
            );
        }
    }

    public function status(): OrderStatus
    {
        return OrderStatus::Paid;
    }

    public function ship(
        string $trackingNumber,
        DateTimeImmutable $shippedAt
    ): ShippedState {
        return new ShippedState(
            $this->paymentId,
            $this->paidAt,
            $trackingNumber,
            $shippedAt
        );
    }

    public function toArray(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'paid_at' => $this->paidAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}