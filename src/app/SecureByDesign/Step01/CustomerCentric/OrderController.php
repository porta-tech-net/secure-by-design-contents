<?php

declare(strict_types=1);

namespace App\SecureByDesign\Step01\CustomerCentric;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController
{
    public function show(
        Request $request,
        int $orderId
    ): JsonResponse {
        $customer = $request->user();

        $order = $customer->orders()
            ->findOrFail($orderId);

        return response()->json($order);
    }

    public function status(
        Request $request,
        int $orderId
    ): JsonResponse {
        $customer = $request->user();

        $order = $customer->orders()
            ->findOrFail($orderId);

        return response()->json([
            'order_id' => $order->id,
            'status' => $order->status,
        ]);
    }
}