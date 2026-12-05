<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step01\RestrictedCustomerCentric;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class CustomerOrders
{
    public function __construct(
        private User $customer
    ) {
    }

    public function find(int $orderId): Order
    {
        return $this->customer
            ->orders()
            ->findOrFail($orderId);
    }

    public function all(): Collection
    {
        return $this->customer
            ->orders()
            ->get();
    }

    public function cancel(int $orderId): Order
    {
        $order = $this->find($orderId);

        $order->status = 'cancelled';
        $order->save();

        return $order;
    }
}