<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step05\PersistenceIntegrity\Domain;

use App\SecureByDesign\Step05\StateTransition\Restricted\Order;
use Illuminate\Support\Facades\DB;

final class OrderRepository
{
    public function save(Order $order): void
    {
        $data = $order->details();

        DB::table('step05_orders')->upsert(
            [
                [
                    'id' => $data['order_id'],
                    'status' => $data['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ],
            ['id'],
            ['status', 'updated_at']
        );
    }

    public function findRecord(int $orderId): ?array
    {
        $record = DB::table('step05_orders')
            ->where('id', $orderId)
            ->first();

        if ($record === null) {
            return null;
        }

        return [
            'order_id' => (int) $record->id,
            'status' => $record->status,
        ];
    }
}