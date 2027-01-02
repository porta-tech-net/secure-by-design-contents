<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\StateObject\ObjectBased\States;

use App\SecureByDesign\Step06\StateObject\Shared\OrderStatus;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final readonly class ShippedState implements OrderState
{
    public function __construct(
        private string $paymentId,
        private DateTimeImmutable $paidAt,
        private string $trackingNumber,
        private DateTimeImmutable $shippedAt
    ) {
        if (trim($paymentId) === '') {
            throw new InvalidArgumentException(
                'Payment ID is required.'
            );
        }

        if (trim($trackingNumber) === '') {
            throw new InvalidArgumentException(
                'Tracking number is required.'
            );
        }

        if ($shippedAt < $paidAt) {
            throw new DomainException(
                'Shipment cannot precede payment.'
            );
        }
    }

    public function status(): OrderStatus
    {
        return OrderStatus::Shipped;
    }

    public function toArray(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'paid_at' => $this->paidAt->format(
                'Y-m-d H:i:s'
            ),
            'tracking_number' => $this->trackingNumber,
            'shipped_at' => $this->shippedAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}