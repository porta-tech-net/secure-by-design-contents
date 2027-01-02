<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\EntityRelay\Relay;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final readonly class ProductReturn
{
    private function __construct(
        private int $orderId,
        private string $trackingNumber,
        private string $returnId,
        private string $reason,
        private DateTimeImmutable $returnedAt
    ) {
    }

    public static function fromShipment(
        Shipment $shipment,
        string $returnId,
        string $reason,
        DateTimeImmutable $returnedAt
    ): self {
        if (trim($returnId) === '') {
            throw new InvalidArgumentException(
                'Return ID is required.'
            );
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException(
                'Return reason is required.'
            );
        }

        if ($returnedAt < $shipment->shippedAt()) {
            throw new DomainException(
                'Return cannot precede shipment.'
            );
        }

        return new self(
            orderId: $shipment->orderId(),
            trackingNumber: $shipment->trackingNumber(),
            returnId: $returnId,
            reason: $reason,
            returnedAt: $returnedAt
        );
    }

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'tracking_number' => $this->trackingNumber,
            'return_id' => $this->returnId,
            'return_reason' => $this->reason,
            'returned_at' => $this->returnedAt->format(
                'Y-m-d H:i:s'
            ),
        ];
    }
}