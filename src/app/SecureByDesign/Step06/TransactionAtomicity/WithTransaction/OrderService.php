<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\TransactionAtomicity\WithTransaction;

use App\SecureByDesign\Step06\TransactionAtomicity\Shared\OrderProcessor;
use Illuminate\Support\Facades\DB;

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
        return DB::transaction(
            fn () => $this->processor->execute(
                $orderId,
                $productId,
                $quantity
            )
        );
    }
}