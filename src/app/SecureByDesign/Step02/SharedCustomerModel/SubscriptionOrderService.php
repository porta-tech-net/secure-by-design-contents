<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step02\SharedCustomerModel;

class SubscriptionOrderService
{
    public function place(
        int $customerId,
        string $productName,
        int $quantity,
        string $paymentMethod
    ): ?Order {
        if ($paymentMethod === 'deferred') {
            $customer = Customer::query()
                ->where('customer_id', $customerId)
                ->first();

            if (
                $customer === null
                || $customer->credit_rating === null
                || $customer->credit_assessed_at === null
                || $customer->credit_expires_at === null
                || $customer->credit_rating < 90
                || $customer->credit_expires_at <= now()
            ) {
                return null;
            }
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