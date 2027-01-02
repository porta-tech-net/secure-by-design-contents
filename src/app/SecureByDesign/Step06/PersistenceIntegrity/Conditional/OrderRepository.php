<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step06\PersistenceIntegrity\Conditional;

use App\SecureByDesign\Step06\PersistenceIntegrity\Shared\Order;
use App\SecureByDesign\Step06\PersistenceIntegrity\Shared\OrderStatus;
use Illuminate\Support\Facades\DB;
use DomainException;
use RuntimeException;

final class OrderRepository
{
    private const TABLE = 'step06_persistence_orders';

    public function insert(Order $order): void
    {
        if ($order->status() !== OrderStatus::Pending) {
            throw new DomainException(
                'Only pending orders can be inserted.'
            );
        }

        $data = $order->toArray();

        DB::table(self::TABLE)->insert([
            'id' => $data['order_id'],
            'total' => $data['total'],
            'status' => $data['status'],
            'payment_id' => $data['payment_id'],
            'cancellation_reason' => $data['cancellation_reason'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function find(int $orderId): Order
    {
        $record = DB::table(self::TABLE)
            ->where('id', $orderId)
            ->first();

        if ($record === null) {
            throw new RuntimeException(
                'Order not found.'
            );
        }

        return Order::restore(
            orderId: (int) $record->id,
            total: (int) $record->total,
            status: OrderStatus::from($record->status),
            paymentId: $record->payment_id,
            cancellationReason: $record->cancellation_reason
        );
    }

    public function save(Order $order): void
    {
        if ($order->status() === OrderStatus::Pending) {
            throw new DomainException(
                'Pending orders cannot be updated.'
            );
        }

        $data = $order->toArray();

        $affectedRows = DB::table(self::TABLE)
            ->where('id', $order->orderId())
            ->where('status', OrderStatus::Pending->value)
            ->update([
                'status' => $data['status'],
                'payment_id' => $data['payment_id'],
                'cancellation_reason' => $data['cancellation_reason'],
                'updated_at' => now(),
            ]);

        if ($affectedRows !== 1) {
            throw new ConcurrentUpdateException(
                'Order update condition was not satisfied.'
            );
        }
    }
}