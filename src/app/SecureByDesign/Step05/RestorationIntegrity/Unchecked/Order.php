<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\RestorationIntegrity\Unchecked;

use InvalidArgumentException;

final class Order
{
    private function __construct(
        private readonly int $orderId,
        private string $status
    ) {
    }

    public static function create(int $orderId): self
    {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Invalid order ID'
            );
        }

        return new self(
            $orderId,
            'pending'
        );
    }

    public static function restore(
        int $orderId,
        string $status
    ): self {
        return new self(
            $orderId,
            $status
        );
    }

    public function details(): array
    {
        return [
            'order_id' => $this->orderId,
            'status' => $this->status,
        ];
    }
}