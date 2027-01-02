<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\TransactionAtomicity\Shared;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class StockRepository
{
    private const TABLE =
        'step06_atomicity_stocks';

    public function find(int $productId): ProductStock
    {
        $record = DB::table(self::TABLE)
            ->where('id', $productId)
            ->first();

        if ($record === null) {
            throw new RuntimeException(
                'Product stock not found.'
            );
        }

        return new ProductStock(
            productId: (int) $record->id,
            quantity: (int) $record->quantity
        );
    }

    public function save(ProductStock $stock): void
    {
        $affected = DB::table(self::TABLE)
            ->where('id', $stock->productId())
            ->update([
                'quantity' => $stock->quantity(),
                'updated_at' => now(),
            ]);

        if ($affected !== 1) {
            throw new RuntimeException(
                'Stock update failed.'
            );
        }
    }
}