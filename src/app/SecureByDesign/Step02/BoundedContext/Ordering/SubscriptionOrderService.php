<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\BoundedContext\Ordering;

use App\SecureByDesign\Step02\BoundedContext\CreditManagement\DeferredPaymentPermission;

final class SubscriptionOrderService
{
    public function __construct(
        private readonly DeferredPaymentPermission $paymentPermission
    ) {
    }

    public function place(
        int $customerId,
        string $productName,
        int $quantity,
        string $paymentMethod
    ): ?Order {
        if (
            $paymentMethod === 'deferred'
            && !$this->paymentPermission
                ->allowsDeferredPayment($customerId)
        ) {
            return null;
        }

        $order = new Order([
            'product_name' => $productName,
            'quantity' => $quantity,
            'payment_method' => $paymentMethod,
            'order_type' => 'subscription',
            'status' => 'ordered',
        ]);

        $order->customer_id = $customerId;

        $order->save();

        return $order;
    }
}