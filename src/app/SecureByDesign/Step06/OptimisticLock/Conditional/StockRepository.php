<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\OptimisticLock\Conditional;

use App\SecureByDesign\Step06\OptimisticLock\Shared\ProductStock;
use App\SecureByDesign\Step06\OptimisticLock\Shared\StockRepository as BaseRepository;
use Illuminate\Database\Query\Builder;

final class StockRepository extends BaseRepository
{
    protected function applyCondition(
        Builder $query,
        ProductStock $stock
    ): Builder {
        return $query->where(
            'status',
            $stock->originalStatus()
        );
    }
}