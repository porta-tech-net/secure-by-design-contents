<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\FailFast\EarlyFailure;

use InvalidArgumentException;

final class OrderService
{
    private int $availableStock = 20;

    public function place(int $quantity): bool
    {
        // 注文数量の契約を確認
        if ($quantity < 1 || $quantity > 10) {
            throw new InvalidArgumentException(
                'Order quantity must be between 1 and 10'
            );
        }

        if ($quantity > $this->availableStock) {
            throw new InvalidArgumentException(
                'Insufficient stock'
            );
        }

        // すべての事前条件を満たしてから在庫を減らす
        $this->availableStock -= $quantity;

        return true;
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}