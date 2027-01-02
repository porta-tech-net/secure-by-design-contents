<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\TransactionAtomicity\WithoutTransaction;

use App\SecureByDesign\Step06\TransactionAtomicity\Shared\OrderProcessor;

final class OrderService
{
    public function __construct(
        private readonly OrderProcessor $processor
    ) {
    }

    public function place(
        int $orderId,
        int $productId,
        int $quantity
    ): array {
        return $this->processor->execute(
            $orderId,
            $productId,
            $quantity
        );
    }
}