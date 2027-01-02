<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\OptimisticLock\Shared;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use DomainException;
use RuntimeException;

abstract class StockRepository
{
    protected const TABLE = 'step06_versioned_stocks';

    final public function insert(ProductStock $stock): void
    {
        DB::table(self::TABLE)->insert([
            'id' => $stock->productId(),
            'quantity' => $stock->quantity(),
            'status' => $stock->status(),
            'version' => $stock->version(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    final public function find(int $productId): ProductStock
    {
        $record = DB::table(self::TABLE)
            ->where('id', $productId)
            ->first();

        if ($record === null) {
            throw new RuntimeException(
                'Product stock not found.'
            );
        }

        $stock = new ProductStock(
            productId: (int) $record->id,
            quantity: (int) $record->quantity,
            version: (int) $record->version
        );

        if ($stock->status() !== $record->status) {
            throw new DomainException(
                'Stock state is inconsistent.'
            );
        }

        return $stock;
    }

    final public function save(
        ProductStock $stock
    ): ProductStock {
        return DB::transaction(function () use ($stock) {
            $query = DB::table(self::TABLE)
                ->where('id', $stock->productId());

            $affectedRows = $this->applyCondition(
                $query,
                $stock
            )->update([
                'quantity' => $stock->quantity(),
                'status' => $stock->status(),
                'version' => DB::raw('version + 1'),
                'updated_at' => now(),
            ]);

            if ($affectedRows !== 1) {
                throw new RuntimeException(
                    'Stock update condition was not satisfied.'
                );
            }

            return $this->find(
                $stock->productId()
            );
        });
    }

    abstract protected function applyCondition(
        Builder $query,
        ProductStock $stock
    ): Builder;
}