<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\Relay;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final readonly class Payment
{
    private function __construct(
        private int $orderId,
        private int $amount,
        private string $paymentId,
        private DateTimeImmutable $paidAt
    ) {
    }

    public static function fromOrder(
        Order $order,
        string $paymentId,
        DateTimeImmutable $paidAt
    ): self {
        if (trim($paymentId) === '') {
            throw new InvalidArgumentException(
                'Payment ID is required.'
            );
        }

        if ($paidAt < $order->orderedAt()) {
            throw new DomainException(
                'Payment cannot precede order creation.'
            );
        }

        return new self(
            orderId: $order->orderId(),
            amount: $order->total(),
            paymentId: $paymentId,
            paidAt: $paidAt
        );
    }

    public function orderId(): int
    {
        return $this->orderId;
    }

    public function paymentId(): string
    {
        return $this->paymentId;
    }

    public function paidAt(): DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'amount' => $this->amount,
            'payment_id' => $this->paymentId,
            'paid_at' => $this->paidAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}