<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\Relay;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final readonly class Shipment
{
    private function __construct(
        private int $orderId,
        private string $paymentId,
        private string $trackingNumber,
        private DateTimeImmutable $shippedAt
    ) {
    }

    public static function fromPayment(
        Payment $payment,
        string $trackingNumber,
        DateTimeImmutable $shippedAt
    ): self {
        if (trim($trackingNumber) === '') {
            throw new InvalidArgumentException(
                'Tracking number is required.'
            );
        }

        if ($shippedAt < $payment->paidAt()) {
            throw new DomainException(
                'Shipment cannot precede payment.'
            );
        }

        return new self(
            orderId: $payment->orderId(),
            paymentId: $payment->paymentId(),
            trackingNumber: $trackingNumber,
            shippedAt: $shippedAt
        );
    }

    public function orderId(): int
    {
        return $this->orderId;
    }

    public function trackingNumber(): string
    {
        return $this->trackingNumber;
    }

    public function shippedAt(): DateTimeImmutable
    {
        return $this->shippedAt;
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'payment_id' => $this->paymentId,
            'tracking_number' => $this->trackingNumber,
            'shipped_at' => $this->shippedAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}