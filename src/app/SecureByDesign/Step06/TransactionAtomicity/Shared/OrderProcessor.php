<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\TransactionAtomicity\Shared;

final class OrderProcessor
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly StockRepository $stocks
    ) {
    }

    public function execute(
        int $orderId,
        int $productId,
        int $quantity
    ): array {
        $stock = $this->stocks->find($productId);

        $stock->sell($quantity);

        $this->orders->insert(
            $orderId,
            $productId,
            $quantity
        );

        $this->stocks->save($stock);

        return [
            'order_id' => $orderId,
            'product_id' => $productId,
            'ordered_quantity' => $quantity,
            'remaining_stock' => $stock->quantity(),
        ];
    }
}