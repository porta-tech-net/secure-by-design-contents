<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\RestorationIntegrity\Persistence;

use App\SecureByDesign\Step05\RestorationIntegrity\Validated\Order;
use Illuminate\Support\Facades\DB;

final class OrderRepository
{
    public function find(int $orderId): ?Order
    {
        $record = DB::table('step05_orders')
            ->where('id', $orderId)
            ->first();

        if ($record === null) {
            return null;
        }

        return Order::restore(
            (int) $record->id,
            $record->status
        );
    }
}