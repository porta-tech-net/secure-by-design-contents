<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step01\OrderCentric;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function show(
        Request $request,
        int $orderId
    ): JsonResponse {
        $customer = $request->user();

        $order = Order::findOrFail($orderId);

        if ((int) $order->customer_id !== (int) $customer->id) {
            abort(403, 'Access denied');
        }

        return response()->json($order);
    }

    public function status(
        Request $request,
        int $orderId
    ): JsonResponse {
        $order = Order::findOrFail($orderId);

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status,
        ]);
    }
}