<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\TransactionAtomicity\Shared;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class OrderRepository
{
    private const TABLE =
        'step06_atomicity_orders';

    public function insert(
        int $orderId,
        int $productId,
        int $quantity
    ): void {
        if ($orderId <= 0) {
            throw new InvalidArgumentException(
                'Order ID must be positive.'
            );
        }

        if ($productId <= 0) {
            throw new InvalidArgumentException(
                'Product ID must be positive.'
            );
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Order quantity must be positive.'
            );
        }

        DB::table(self::TABLE)->insert([
            'id' => $orderId,
            'product_id' => $productId,
            'quantity' => $quantity,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}