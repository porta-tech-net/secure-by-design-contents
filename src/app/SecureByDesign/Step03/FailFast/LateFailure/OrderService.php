<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step03\FailFast\LateFailure;

use InvalidArgumentException;

final class OrderService
{
    private int $availableStock = 20;

    public function place(int $quantity): bool
    {
        if ($quantity > $this->availableStock) {
            throw new InvalidArgumentException(
                'Insufficient stock'
            );
        }

        // 在庫を減らす
        $this->availableStock -= $quantity;

        // 在庫変更後に注文数量の契約を確認
        if ($quantity < 1 || $quantity > 10) {
            throw new InvalidArgumentException(
                'Order quantity must be between 1 and 10'
            );
        }

        return true;
    }

    public function getAvailableStock(): int
    {
        return $this->availableStock;
    }
}