<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step01\RestrictedCustomerCentric;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function index(
        Request $request
    ): JsonResponse {
        $orders = new CustomerOrders(
            $request->user()
        );

        return response()->json(
            $orders->all()
        );
    }

    public function show(
        Request $request,
        int $orderId
    ): JsonResponse {
        $orders = new CustomerOrders(
            $request->user()
        );

        return response()->json(
            $orders->find($orderId)
        );
    }

    public function status(
        Request $request,
        int $orderId
    ): JsonResponse {
        $orders = new CustomerOrders(
            $request->user()
        );

        $order = $orders->find($orderId);

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status,
        ]);
    }

    public function cancel(
        Request $request,
        int $orderId
    ): JsonResponse {
        $orders = new CustomerOrders(
            $request->user()
        );

        $order = $orders->cancel($orderId);

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status,
        ]);
    }
}